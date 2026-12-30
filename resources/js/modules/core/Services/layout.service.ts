/** Compares a whole segment of the path, so that "/authors" is not an authentication page. */
export const isAuthUrl = (url: string): boolean =>
    url.split(/[?#]/)[0].split('/').includes('auth');
