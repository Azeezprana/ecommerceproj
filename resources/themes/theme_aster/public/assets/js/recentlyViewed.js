const RV_LIMIT = 10;

function rvAdd(productId) {
    let items = JSON.parse(localStorage.getItem('recently_viewed')) || [];

    items = items.filter(id => id !== productId);
    items.unshift(productId);

    if (items.length > RV_LIMIT) {
        items.length = RV_LIMIT;
    }

    localStorage.setItem('recently_viewed', JSON.stringify(items));
}

function rvGet() {
    return JSON.parse(localStorage.getItem('recently_viewed')) || [];
}

function rvClear() {
    localStorage.removeItem('recently_viewed');
}
