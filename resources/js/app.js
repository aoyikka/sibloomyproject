import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('bouquetBuilder', (flowers) => ({
    flowers,
    quantities: {},
    note: '',

    get selectedFlowers() {
        return this.flowers
            .filter((flower) => (this.quantities[flower.id] || 0) > 0)
            .map((flower) => ({
                ...flower,
                quantity: this.quantities[flower.id],
                subtotalCents: flower.pricePerStemCents * this.quantities[flower.id],
            }));
    },

    get totalStems() {
        return this.selectedFlowers.reduce((total, flower) => total + flower.quantity, 0);
    },

    get totalCents() {
        return this.selectedFlowers.reduce((total, flower) => total + flower.subtotalCents, 0);
    },

    quantityFor(flower) {
        return this.quantities[flower.id] || 0;
    },

    changeQuantity(flower, change) {
        const quantity = Math.min(flower.stock, Math.max(0, this.quantityFor(flower) + change));

        if (quantity === 0) {
            delete this.quantities[flower.id];
            return;
        }

        this.quantities[flower.id] = quantity;
    },

    removeFlower(flower) {
        delete this.quantities[flower.id];
    },

    formatPrice(cents) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0,
        }).format(cents / 100);
    },
}));

Alpine.start();
