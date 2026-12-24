export const state = {
    media: [],
    activeAura: 'all',
    currentPage: 1,
    itemsPerPage: 8,
    currentUser: null,
    bookmarkedIds: new Set(),
};

export function userRoleName(user = state.currentUser) {
    if (!user) return null;
    if (typeof user.role === 'string') return user.role;
    return user.role?.name || null;
}
