window.addEventListener( 'beforeunload', function(e){
	if( window.working ){
		e.preventDefault();
		e.returnValue = '';
	}else{
		delete e['returnValue'];
	}
});

window.addEventListener( 'load', function(){
	const $wrapper = jQuery('#your-blocks');
	const $show_core_switch = jQuery('#show_core_blocks_label input');

	var usage_failed = false;
	var pending_saves = 0;
	var save_queue = jQuery.Deferred().resolve().promise();

	wp.blockLibrary.registerCoreBlocks();
	var blocks = wp.blocks.getBlockTypes();

	blocks.sort( function( a, b ){
		const nameA = a.title.toUpperCase();
		const nameB = b.title.toUpperCase();
		return nameA < nameB ? -1 : ( nameA > nameB ? 1 : 0 );
	});

	blocks = blocks.filter(function( block ){
		return block.name !== 'core/missing' && block.name !== 'core/block';
	});

	render_groupby_categories();

	block_count();

	scan_usage( 0 );

	function block_count(){
		let count = jQuery('.block-item:visible').length;
		jQuery('.block-count').text( dubeb_strings.blocks_found.replace( '{0}', count ) );
	}

	// titles can contain HTML entities, so decode them first and then escape everything
	function esc( text ){
		let textarea = document.createElement('textarea');
		textarea.innerHTML = text === undefined || text === null ? '' : String( text );
		return textarea.value.replace( /[&<>"']/g, char => '&#' + char.charCodeAt( 0 ) + ';' );
	}

	// load usage of all blocks

	function usage_text( block ){
		if( block.usage === 1 ) return dubeb_strings.in_use;
		if( block.usage === 0 ) return dubeb_strings.not_used;
		return usage_failed ? dubeb_strings.usage_failed : dubeb_strings.loading;
	}

	function refresh_usage(){
		$wrapper.find('.block-item').each(function(){
			let block_name = this.getAttribute('data-block');
			let block = blocks.find( item => item.name == block_name );
			this.setAttribute( 'data-usage', block.usage === undefined ? '' : block.usage );
			jQuery( this ).find('.usage-info code').text( usage_text( block ) );
		});
	}

	function scan_usage( after, is_retry ){
		jQuery.post( ajaxurl, {
			action: 'dubeb_scan_usage',
			after: after,
			nonce: dubeb_data.nonce
		}).then(function( response ){
			return response && response.success ? response.data : jQuery.Deferred().reject();
		}).then(function( data ){
			blocks.forEach(function( block ){
				if( data.used.includes( block.name ) ){
					block.usage = 1;
				}else if( ! data.next && block.usage !== 1 ){
					// not used is certain only when everything is scanned
					block.usage = 0;
				}
			});
			refresh_usage();

			if( data.next ){
				scan_usage( data.next );
			}
		}, function(){
			if( ! is_retry ){
				scan_usage( after, true );
			}else{
				usage_failed = true;
				refresh_usage();
			}
		});
	}

	// icon can be a dashicon name, SVG string, React element or component, optionally wrapped in object with src and colors

	function render_icon( icon ){
		const default_icon = '<span class="dashicons dashicons-block-default"></span>';
		let has_src = !! icon && typeof icon == 'object' && icon.src !== undefined;
		let src = has_src ? icon.src : icon;
		let colors = '';

		if( has_src ){
			if( icon.foreground ) colors += 'color:' + icon.foreground + ';';
			if( icon.background ) colors += 'background-color:' + icon.background + ';';
		}

		let style = colors ? ` style="${esc( colors )}"` : '';

		if( ! src ) return default_icon;

		if( typeof src == 'string' ){
			return src.trim().startsWith('<') ? `<span${style} class="dashicons">${src}</span>` : `<span${style} class="dashicons dashicons-${esc( src )}"></span>`;
		}

		try{
			// works the same in all React versions, unlike ReactDOM.render
			let html = wp.element.renderToString( wp.element.isValidElement( src ) ? src : wp.element.createElement( src ) );
			return html ? `<span${style} class="dashicons">${html}</span>` : default_icon;
		}catch( e ){
			// e.g. components with hooks can not be rendered to string
			return default_icon;
		}
	}

	function render_block( block ){
		return `
			<div class="block-item" data-block="${block.name}" data-usage="${ block.usage !== 0 && block.usage !== 1 ? '' : block.usage }">
				<label class="header" title="${dubeb_strings.enable_disable_block}">
					<div class="icon">
						${render_icon( block.icon )}
					</div>
					<div class="title">
						<strong>${esc( block.title )}</strong>
					</div>
					<span class="spinner" style="margin:0 10px 0 0"></span>
					<div class="switch">
						<input type="checkbox" name="enabled[]" value="${block.name}"${ dubeb_data.disabled.includes( block.name ) ? '' : 'checked' }>
						<span></span>
					</div>
				</label>
				<div class="body">
					<div class="info">
						<div class="usage-info">
							${dubeb_strings.usage} <code>${ usage_text( block ) }</code>
						</div>
						<div class="name-info">
							${dubeb_strings.name} <strong>${block.name}</strong>
						</div>
						<div class="category-info">
							${dubeb_strings.category} <strong>${esc( block.category )}</strong>
						</div>
					</div>
					${ block.description && block.title != block.description ? `<div class="description">${esc( block.description )}</div>` : '' }
				</div>
			</div>
		`;
	}

	function render_blocks( blocks ){
		let blocks_html = '';
		blocks.forEach(function( block ){
			blocks_html += render_block( block );
		});
		return blocks_html;
	}

	// save changes one by one, parallel requests would overwrite each other

	function set_disabled( block_names, disabling ){
		dubeb_data.disabled = dubeb_data.disabled.filter( item => ! block_names.includes( item ) );
		if( disabling ){
			dubeb_data.disabled = dubeb_data.disabled.concat( block_names );
		}
	}

	function save_blocks( block_names, disabling, $blocks ){
		if( ! block_names.length ) return;

		let changed = block_names.filter( name => dubeb_data.disabled.includes( name ) !== disabling );

		set_disabled( block_names, disabling );
		$blocks.find('.spinner').addClass('is-active');
		$blocks.css( 'pointer-events', 'none' );
		pending_saves++;
		window.working = true;

		save_queue = save_queue.then(function(){
			return jQuery.post( ajaxurl, {
				action: disabling ? 'dubeb_disable_blocks' : 'dubeb_enable_blocks',
				blocks: block_names,
				nonce: dubeb_data.nonce
			});
		}).then(function( response ){
			return response && response.success ? true : jQuery.Deferred().reject();
		}).then( null, function(){
			// return switches to the previous state
			set_disabled( changed, ! disabling );
			$wrapper.find('[name="enabled[]"]').each(function(){
				if( changed.includes( this.value ) ){
					this.checked = disabling;
				}
			});
			alert( dubeb_strings.save_failed );
			// continue with the next changes in the queue
			return jQuery.Deferred().resolve();
		}).then(function(){
			$blocks.find('.spinner').removeClass('is-active');
			$blocks.css( 'pointer-events', '' );
			pending_saves--;
			window.working = pending_saves > 0;
		});
	}

	// enable / disable block

	jQuery(document).on('change', '[name="enabled[]"]', function(){
		save_blocks( [ this.value ], ! this.checked, jQuery(this).closest('.block-item') );
	});

	// show / hide core blocks

	$show_core_switch.on('change', function(){
		jQuery('#your-blocks .category, #your-blocks .block-item').hide();
		if( this.checked ){
			jQuery('#your-blocks .category, #your-blocks .block-item').show();
		}else{
			jQuery('#your-blocks .block-item').each(function( index, block_el ){
				if( jQuery( block_el ).attr('data-block').substr(0,5) !== 'core/' ){
					jQuery( block_el ).show();
					jQuery( block_el ).closest('.category').show();
				}
			});
		}
		block_count();
	});

	// grouping

	function render_category( title, addition, filtered_blocks ){
		$wrapper.append(`
			<div class="category">
				<div class="header">
					<div class="title">
						<strong>${esc( title ).toUpperCase()}</strong> ${addition} (${filtered_blocks.length})
					</div>
				</div>
				<div class="body">
					${render_blocks( filtered_blocks )}
				</div>
			</div>
		`);
	}

	function render_groupby_categories(){
		let categories = wp.blocks.getCategories();
		categories.forEach(function( category ){
			let category_blocks = blocks.filter(function( block ){
				return block.category == category.slug;
			});
			if( category_blocks.length ){
				let maybeSlug = '';
				if( category.title.toUpperCase().replace(/\s/g, '-').substr( 0, category.slug.length ) != category.slug.toUpperCase().substr( 0, category.title.length ) ){
					maybeSlug = ` <code>[${esc( category.slug )}]</code> `;
				}

				render_category( category.title, maybeSlug, category_blocks );
			}
		});
	}
});