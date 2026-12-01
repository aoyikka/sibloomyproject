import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('bouquetBuilder', (flowers, oldSelections = [], oldNote = '', pricingTiers = []) => {
    const quantities = {};

    if (Array.isArray(oldSelections)) {
        oldSelections.forEach((selection) => {
            if (!selection || typeof selection !== 'object') {
                return;
            }

            const flower = flowers.find((item) => Number(item.id) === Number(selection.flower_id));
            const quantity = Number(selection.quantity);

            if (flower && Number.isInteger(quantity) && quantity > 0) {
                quantities[flower.id] = quantity;
            }
        });
    }

    return {
        flowers,
        pricingTiers,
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

        get additionalFeeCents() {
            if (this.totalStems < 1) {
                return null;
            }

            const tier = this.pricingTiers.find((item) => this.totalStems <= item.maximumStemCount);

            return tier ? tier.feeCents : null;
        },

        get estimatedTotalCents() {
            return this.totalCents + (this.additionalFeeCents ?? 0);
        },

        get pricingMessage() {
            if (this.selectedFlowers.length === 0 || this.additionalFeeCents !== null) {
                return '';
            }

            if (this.pricingTiers.length === 0) {
                return 'DIY additional pricing has not been configured yet. Please contact us before adding this bouquet.';
            }

            const maximum = this.pricingTiers[this.pricingTiers.length - 1].maximumStemCount;

            return `This selection exceeds the largest configured tier of ${maximum} stems. Please reduce the quantity or contact us.`;
        },

        quantityFor(flower) {
            return this.quantities[flower.id] || 0;
        },

        changeQuantity(flower, change) {
            const quantity = Math.max(0, this.quantityFor(flower) + change);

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
