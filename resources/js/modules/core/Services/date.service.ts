/** The back sends dates in UTC: they are shown in the time zone of the browser. */
const format = (date: string, options: Intl.DateTimeFormatOptions) =>
    new Intl.DateTimeFormat('fr-FR', options).format(new Date(date));

export const formatDate = (date: string): string =>
    format(date, { dateStyle: 'short' });

export const formatDateTime = (date: string): string =>
    format(date, { dateStyle: 'short', timeStyle: 'short' });
