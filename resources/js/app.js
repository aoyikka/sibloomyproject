import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('bouquetBuilder', (flowers, oldSelections = [], oldNote = '') => {
    const quantities = {};

    if (Array.isArray(oldSelections)) {
        oldSelections.forEach((selection) => {
            if (!selection || typeof selection !== 'object') {
                return;
            }

            const flower = flowers.find((item) => Number(item.id) === Number(selection.flower_id));
            const quantity = Number(selection.quantity);

            if (flower && Number.isInteger(quantity) && quantity > 0) {
                quantities[flower.id] = Math.min(quantity, flower.stock);
            }
        });
    }

    return {
        flowers,
        quantities,
        note: typeof oldNote === 'string' ? oldNote : '',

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
    };
});

Alpine.start();
