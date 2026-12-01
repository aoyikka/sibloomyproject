import './bootstrap';

import Alpine from 'alpinejs';
import html2canvas from 'html2canvas';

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

document.addEventListener('DOMContentLoaded', () => {
    const button = document.querySelector('[data-download-receipt]');
    const receipt = document.getElementById('order-receipt');
    const feedback = document.querySelector('[data-receipt-feedback]');
    const buttonLabel = button?.querySelector('[data-receipt-button-label]');

    if (!button || !receipt || !feedback || !buttonLabel) {
        return;
    }

    button.addEventListener('click', async () => {
        button.disabled = true;
        buttonLabel.textContent = 'Preparing receipt...';
        feedback.textContent = '';

        try {
            if (document.fonts?.ready) {
                await document.fonts.ready;
            }

            const canvas = await html2canvas(receipt, {
                backgroundColor: '#ffffff',
                scale: 2,
                logging: false,
                onclone: (clonedDocument) => {
                    const fallbackColor = (property) => {
                        if (property.includes('shadow') || property.includes('image')) {
                            return 'none';
                        }

                        if (property.includes('border') || property.includes('outline') || property.includes('ring')) {
                            return '#fbcfe8';
                        }

                        if (property.includes('background')) {
                            return '#ffffff';
                        }

                        return '#475569';
                    };
                    const normalizeRules = (rules) => {
                        Array.from(rules).forEach((rule) => {
                            if (rule.style) {
                                for (let index = rule.style.length - 1; index >= 0; index -= 1) {
                                    const property = rule.style.item(index);
                                    const value = rule.style.getPropertyValue(property);

                                    if (/(?:oklch|oklab|lch|lab|color)\s*\(/i.test(value)) {
                                        rule.style.setProperty(property, fallbackColor(property), rule.style.getPropertyPriority(property));
                                    }
                                }
                            }

                            if (rule.cssRules) {
                                normalizeRules(rule.cssRules);
                            }
                        });
                    };

                    Array.from(clonedDocument.styleSheets).forEach((styleSheet) => {
                        if (styleSheet.href && new URL(styleSheet.href).origin !== window.location.origin) {
                            return;
                        }

                        normalizeRules(styleSheet.cssRules);
                    });

                    clonedDocument.documentElement.style.backgroundColor = '#ffffff';
                    clonedDocument.documentElement.style.color = '#475569';
                    clonedDocument.body.style.backgroundColor = '#ffffff';
                    clonedDocument.body.style.color = '#475569';
                },
            });
            const download = document.createElement('a');
            const orderCode = button.dataset.orderCode || 'order';
            const safeOrderCode = orderCode.replace(/[^A-Za-z0-9_-]/g, '-');

            download.download = `SIBLOOMY-Receipt-${safeOrderCode}.png`;
            download.href = canvas.toDataURL('image/png');
            download.click();
        } catch (error) {
            console.error('Unable to generate the order receipt image.', error);
            feedback.textContent = 'We could not create the receipt image. Please try again or save this page instead.';
        } finally {
            button.disabled = false;
            buttonLabel.textContent = 'Download Receipt';
        }
    });
});
