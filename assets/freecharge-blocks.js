(function (wcBlocksRegistry, wcSettings, wpElement, wpHtmlEntities, wpI18n) {
    'use strict';

    var settings = wcSettings.getSetting('freecharge_data', {});
    var defaultLabel = wpI18n.__('Freecharge', 'arlen-woo-freecharge');
    var label = wpHtmlEntities.decodeEntities(settings.title || defaultLabel);

    var Content = function () {
        return wpElement.createElement(
            'p',
            null,
            wpHtmlEntities.decodeEntities(settings.description || '')
        );
    };

    var Label = function (props) {
        var PaymentMethodLabel = props.components.PaymentMethodLabel;
        var iconEl = settings.icon
            ? wpElement.createElement('img', {
                  src: settings.icon,
                  alt: label,
                  style: { marginLeft: '8px', verticalAlign: 'middle', height: '20px', width: 'auto' }
              })
            : null;
        return wpElement.createElement(
            'span',
            { style: { display: 'inline-flex', alignItems: 'center' } },
            wpElement.createElement(PaymentMethodLabel, { text: label }),
            iconEl
        );
    };

    wcBlocksRegistry.registerPaymentMethod({
        name: 'freecharge',
        label: wpElement.createElement(Label, null),
        content: wpElement.createElement(Content, null),
        edit: wpElement.createElement(Content, null),
        canMakePayment: function () {
            return true;
        },
        ariaLabel: label,
        supports: {
            features: settings.supports || ['products', 'refunds']
        }
    });
})(
    window.wc.wcBlocksRegistry,
    window.wc.wcSettings,
    window.wp.element,
    window.wp.htmlEntities,
    window.wp.i18n
);
