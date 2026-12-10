( function () {
	const { registerPaymentMethod } = window.wc.wcBlocksRegistry;
	const { createElement } = window.wp.element;
	const { decodeEntities } = window.wp.htmlEntities;
	const settings = window.wc.wcSettings.getSetting( 'satdpaga_infinitepay_data', {} );

	const label = decodeEntities( settings.title ) || 'InfinitePay';

	const Content = () => {
		return createElement(
			'div',
			null,
			decodeEntities( settings.description || '' )
		);
	};

	registerPaymentMethod( {
		name: 'satdpaga_infinitepay',
		label: label,
		content: createElement( Content, null ),
		edit: createElement( Content, null ),
		canMakePayment: ( args ) => ! args.cartTotals || ! args.cartTotals.currency_code || args.cartTotals.currency_code === 'BRL',
		ariaLabel: label,
		supports: {
			features: settings.supports || [ 'products' ],
		},
	} );
} )();
