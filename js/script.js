wp.domReady(function(){
	dubeb_blocks.forEach(function( blockName ){
		if( blockName && wp.blocks.getBlockType( blockName ) !== undefined ){
			wp.blocks.unregisterBlockType( blockName );
		}
	});
});