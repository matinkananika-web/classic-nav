( () => {
	const { registerPaymentMethod } = window.wc.wcBlocksRegistry;
	const { getSetting } = window.wc.wcSettings;
	const { createElement } = window.wp.element;
	const { decodeEntities } = window.wp.htmlEntities;
	const data = getSetting( 'cnzb_data', {} );
	const title = decodeEntities( data.title || 'پرداخت آنلاین' );
	const Content = () => createElement( 'p', null, decodeEntities( data.description || '' ) );
	registerPaymentMethod( {
		name: 'cnzb',
		label: createElement( 'span', null, title ),
		ariaLabel: title,
		content: createElement( Content ),
		edit: createElement( Content ),
		canMakePayment: () => true,
		supports: { features: [ 'products' ] },
	} );
} )();
