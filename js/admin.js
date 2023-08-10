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

	function block_count(){
		let count = jQuery('.block-item:visible').length;
		jQuery('.block-count').text(`${count} blocks found`);
	}

	function render_block( block ){
		if( block.usage !== 0 && block.usage !== 1 ){
			jQuery.post( ajaxurl, {
				action: 'is_block_used',
				block: block.name,
				nonce: dubeb_data.nonce
			}, function( response ){
				block.usage = parseInt( response );
				jQuery( '.block-item[data-block="' + block.name + '"]' ).attr( 'data-usage', block.usage ).find('.usage-info code').text( block.usage ? dubeb_strings.in_use : dubeb_strings.not_used );
			});
		}

		let icon_html = '';
		let render_icon = null;
		if( typeof block.icon == 'string' ){
			if( block.icon.substr(0,1) == '<' ){
				icon_html = `<span class="dashicons">${block.icon}</span>`;
			}else{
				icon_html = `<span class="dashicons dashicons-${block.icon}"></span>`;
			}
		}else{
			let react_icon = document.getElementById('react_icon');

			let maybe_colors = '';
			if( block.icon.foreground || block.icon.background ){
				maybe_colors = 'style="';
				if( block.icon.foreground ){
					maybe_colors += 'color:' + block.icon.foreground + ';';
				}
				if( block.icon.background ){
					maybe_colors += 'background-color:' + block.icon.background;
				}
				maybe_colors += '"';
			}
			
			if( typeof block.icon.src == 'string' ){
				if( block.icon.src.substr(0,1) == '<' ){
					icon_html = block.icon.src;
				}else{
					icon_html = `<span ${maybe_colors} class="dashicons dashicons-${block.icon.src}"></span>`;
				}
			}else if( typeof block.icon.src == 'undefined' ){
				ReactDOM.render( block.icon, react_icon );
				icon_html = `<span ${maybe_colors} class="dashicons">${react_icon.innerHTML}</span>`;
			}else{
				if( typeof block.icon.src == 'function' ){
					if( block.icon.src.toString().indexOf('createElement') >= 0 ){
						ReactDOM.render( block.icon.src(), react_icon );
					}
				}else{
					ReactDOM.render( block.icon.src, react_icon );
				}
				icon_html = `<span ${maybe_colors} class="dashicons">${react_icon.innerHTML}</span>`;
			}
		}

		return `
			<div class="block-item" data-block="${block.name}" data-usage="${ block.usage !== 0 && block.usage !== 1 ? '' : block.usage }">
				<label class="header" title="${dubeb_strings.enable_disable_block}">
					<div class="icon">
						${icon_html}
					</div>
					<div class="title">
						<strong>${block.title}</strong>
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
							${dubeb_strings.usage} <code>${ block.usage === 0 ? dubeb_strings.not_used : ( block.usage === 1 ? dubeb_strings.in_use : dubeb_strings.loading ) }</code>
						</div>
						<div class="name-info">
							${dubeb_strings.name} <strong>${block.name}</strong>
						</div>
						<div class="category-info">
							${dubeb_strings.category} <strong>${block.category}</strong>
						</div>
					</div>
					${ block.description && block.title != block.description ? `<div class="description">${block.description}</div>` : '' }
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

	// enable / disable block

	jQuery(document).on('change', '[name="enabled[]"]', function(){
		let isDisabled = ! this.checked;
		let $input = jQuery(this);
		let block_name = $input.closest('[data-block]').attr('data-block');
		let $spinner = $input.closest('.block-item').find('.spinner');

		$spinner.addClass('is-active');
		$input.css('pointer-events', 'none');
		window.working = true;

		jQuery.post( ajaxurl, {
			action: isDisabled ? 'disable_blocks' : 'enable_blocks',
			blocks: block_name,
			nonce: dubeb_data.nonce
		}, function( response ){
			if( parseInt( response ) == 1 ){
				$spinner.removeClass('is-active');
				$input.css('pointer-events', 'all');
				window.working = false;
			}
		});

		if( isDisabled ){
			dubeb_data.disabled.push( block_name );
		}else{
			dubeb_data.disabled = dubeb_data.disabled.filter(function( item ){
				return block_name != item;
			});
		}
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
						<strong>${title.toUpperCase()}</strong> ${addition} (${filtered_blocks.length})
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
					maybeSlug = ` <code>[${category.slug}]</code> `;
				}

				render_category( category.title, maybeSlug, category_blocks );
			}
		});
	}
});