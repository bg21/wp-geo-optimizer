/**
 * GEO Optimizer: ícone na barra do editor com atalhos para inserir blocos e shortcodes.
 * O clique insere logo abaixo do bloco selecionado (ou no fim do texto).
 */
( function ( plugins, element, components, data, blocks, i18n, editor, editPost ) {
	const el = element.createElement;
	const { __ } = i18n;
	const { Button } = components;

	const PluginSidebar = ( editor && editor.PluginSidebar ) || ( editPost && editPost.PluginSidebar );
	const PluginSidebarMoreMenuItem = ( editor && editor.PluginSidebarMoreMenuItem ) || ( editPost && editPost.PluginSidebarMoreMenuItem );
	if ( ! PluginSidebar ) {
		return;
	}

	const BLOCKS = [
		{ name: 'geo-optimizer/summary', label: __( 'Resumo', 'geo-optimizer' ), icon: 'excerpt-view' },
		{ name: 'geo-optimizer/ai-faq', label: __( 'FAQ', 'geo-optimizer' ), icon: 'admin-comments' },
		{ name: 'geo-optimizer/citation', label: __( 'Citação (como citar)', 'geo-optimizer' ), icon: 'index-card' },
		{ name: 'geo-optimizer/sources', label: __( 'Fontes', 'geo-optimizer' ), icon: 'library' },
		{ name: 'geo-optimizer/comparison', label: __( 'Tabela comparativa', 'geo-optimizer' ), icon: 'editor-table' },
	];

	const SHORTCODES = [
		{ label: __( 'Resumo', 'geo-optimizer' ), code: '[geo_summary title="Resumo"]Escreva o resumo aqui[/geo_summary]' },
		{ label: __( 'FAQ', 'geo-optimizer' ), code: '[geo_ai_faq question="Pergunta?"]Resposta curta.[/geo_ai_faq]' },
		{ label: __( 'Citação', 'geo-optimizer' ), code: '[geo_citation title="Como citar"]Autor (ano). Título. URL[/geo_citation]' },
		{ label: __( 'Fontes', 'geo-optimizer' ), code: '[geo_sources title="Fontes" sources="Nome da fonte|https://exemplo.com"]' },
		{ label: __( 'Tabela comparativa', 'geo-optimizer' ), code: '[geo_comparison head1="Recurso" head2="Produto A" head3="Produto B" rows="Preço:$$:$$$;Prazo:5 dias:10 dias"]' },
	];

	/**
	 * Insere o bloco abaixo do selecionado; se o selecionado for um parágrafo vazio, troca por ele.
	 */
	function insertBlock( block ) {
		const store = data.select( 'core/block-editor' );
		const actions = data.dispatch( 'core/block-editor' );
		const selectedId = store.getSelectedBlockClientId();

		if ( selectedId ) {
			const selected = store.getBlock( selectedId );
			const isEmptyParagraph = selected && 'core/paragraph' === selected.name && ! selected.attributes.content;
			if ( isEmptyParagraph ) {
				actions.replaceBlocks( selectedId, block );
				return;
			}
			const root = store.getBlockRootClientId( selectedId );
			actions.insertBlocks( block, store.getBlockIndex( selectedId ) + 1, root );
			return;
		}
		actions.insertBlocks( block );
	}

	function Group( props ) {
		return el( 'div', { style: { marginBottom: '20px' } },
			el( 'h2', { style: { fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.06em', margin: '0 0 4px' } }, props.title ),
			props.hint && el( 'p', { style: { margin: '0 0 10px', color: '#757575', fontSize: '12px' } }, props.hint ),
			props.children
		);
	}

	function ItemButton( props ) {
		return el( Button, {
			variant: 'secondary',
			icon: props.icon,
			onClick: props.onClick,
			style: { width: '100%', justifyContent: 'flex-start', marginBottom: '6px' },
		}, props.label );
	}

	function Panel() {
		return el( 'div', { style: { padding: '16px' } },
			el( Group, { title: __( 'Blocos', 'geo-optimizer' ), hint: __( 'Clique para inserir abaixo do bloco selecionado.', 'geo-optimizer' ) },
				BLOCKS.map( function ( b ) {
					return el( ItemButton, {
						key: b.name,
						label: b.label,
						icon: b.icon,
						onClick: function () { insertBlock( blocks.createBlock( b.name ) ); },
					} );
				} )
			),
			el( Group, { title: __( 'Shortcodes', 'geo-optimizer' ), hint: __( 'Para quem prefere escrever em código. Edite o texto depois de inserir.', 'geo-optimizer' ) },
				SHORTCODES.map( function ( sc ) {
					return el( ItemButton, {
						key: sc.code,
						label: sc.label,
						icon: 'shortcode',
						onClick: function () { insertBlock( blocks.createBlock( 'core/shortcode', { text: sc.code } ) ); },
					} );
				} )
			)
		);
	}

	plugins.registerPlugin( 'geo-optimizer-quick-insert', {
		icon: 'chart-area',
		render: function () {
			return el( element.Fragment, null,
				PluginSidebarMoreMenuItem && el( PluginSidebarMoreMenuItem, { target: 'geo-optimizer-sidebar', icon: 'chart-area' }, 'GEO Optimizer' ),
				el( PluginSidebar, { name: 'geo-optimizer-sidebar', title: 'GEO Optimizer', icon: 'chart-area' }, el( Panel ) )
			);
		},
	} );
}( window.wp.plugins, window.wp.element, window.wp.components, window.wp.data, window.wp.blocks, window.wp.i18n, window.wp.editor, window.wp.editPost ) );
