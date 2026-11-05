import { usePage } from '@inertiajs/vue3';

export function formatCurrency(value, symbol = '$') {
    const amount = Number(value);
    const formatted = Math.abs(amount).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

    return `${amount < 0 ? '-' : ''}${symbol}${formatted}`;
}

/** Currency formatter bound to settings.currency_symbol from the shared props. */
export function useCurrency() {
    const page = usePage();

    return {
        formatCurrency: (value) =>
            formatCurrency(value, page.props.settings?.currency_symbol ?? '$'),
    };
}
