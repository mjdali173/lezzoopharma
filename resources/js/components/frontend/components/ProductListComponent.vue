<template>
    <div v-if="products.length > 0" v-for="product in products"
        class="sm:p-2 miron rounded-2xl sm:shadow-card transition-all duration-300 sm:hover:shadow-hover group">
        <div class="relative overflow-hidden rounded-xl isolate">
            <label
                class="capitalize text-xs font-semibold rounded-xl py-1 px-2 shadow-badge absolute top-3 left-3 z-10 bg-secondary text-white"
                v-if="product.is_offer && product.flash_sale">{{ $t('label.flash_sale') }}</label>

            <button type="button" @click.prevent="wishlist(product, product.wishlist = !product.wishlist)"
                :class="product.wishlist ? 'lab-fill-heart text-primary' : 'lab-line-heart'"
                class="w-7 h-7 leading-7 rounded-full text-center text-base shadow-badge absolute top-3 right-3 z-10 bg-white">
            </button>

            <router-link class="overflow-hidden rounded-xl w-full"
                :to="{ name: 'frontend.product.details', params: { slug: product.slug } }">
                <img :src="product.cover" alt="product"
                    class="w-full rounded-xl transition-all duration-300 group-hover:scale-105 group-hover:rotate-3">
            </router-link>
        </div>

        <router-link class="block overflow-hidden text-ellipsis" :to="{ name: 'frontend.product.details', params: { slug: product.slug } }">
            <div class="px-1 sm:px-0 pt-4 pb-2">
                <h3 class="capitalize text-base font-semibold whitespace-nowrap transition-all duration-300 hover:text-primary">
                    {{ product.name }}
                </h3>

                <div class="flex flex-wrap items-center gap-2 mb-5">
                    <div class="flex items-center gap-1">
                        <starRating border-color="#FFBC1F" :rounded-corners="true" :padding="2.5" :border-width="2.5"
                            :star-size="9" class="mt-[2px]" inactive-color="#FFFFFF" active-color="#FFBC1F"
                            :round-start-rating="false" :show-rating="false" :read-only="true" :max-rating="5"
                            :rating="(product.rating_star / product.rating_star_count)" />
                    </div>
                    <div v-if="product.rating_star_count > 0" class="flex items-center gap-1 mt-[5px]">
                        <span class="text-xs font-medium whitespace-nowrap text-text">{{ (product.rating_star /
                            product.rating_star_count).toFixed(1) }}</span>
                        <span class="text-xs font-medium whitespace-nowrap text-text hover:text-primary">({{
                            product.rating_star_count }} {{ product.rating_star_count > 1 ? $t('label.reviews') :
                                $t('label.review') }})</span>
                    </div>
                </div>

                <div class="flex flex-wrap-reverse items-center gap-x-3 gap-y-1" v-if="product.is_offer">
                    <h3 class="text-xl sm:text-[22px] font-bold">
<span>{{ formatPrice(product.discounted_price, product.currency) }}</span>
                    </h3>
                    <h4 class="text-sm sm:text-base font-semibold text-shopperz-red">
                        <del>{{ product.currency_price }}</del>
                    </h4>
                </div>
                <h4 class="text-xl sm:text-[22px] font-bold" v-else>
{{ formatPrice(product.currency_price, product.currency) }}
                </h4>
            </div>
        </router-link>
        <div class="px-1 sm:px-0 pb-4">
            <button
                @click.prevent="addToCart(product)"
                :disabled="product.stock !== undefined && product.stock !== null && product.stock !== '' ? parseNumber(product.stock) <= 0 : false"
                class="w-full mt-3 px-4 py-3 rounded-full text-sm font-semibold text-white transition-all duration-300 bg-primary hover:bg-primary/90 disabled:cursor-not-allowed disabled:bg-slate-300"
                type="button">
                <i class="lab-line-bag text-base"></i>
                <span>{{ $t('button.add_to_cart') }}</span>
            </button>
        </div>
    </div>
</template>

<script>

import starRating from "vue-star-rating";
import router from "../../../router";
import alertService from "../../../services/alertService";
import appService from "../../../services/appService";
export default {
    name: "ProductListComponent",
    components: {
        starRating
    },
    props: {
        "products": "object",
    },
    data() {
        return {
            rating: []
        }
    },
    methods: {
        wishlist: function (product, toggle) {
            this.$store.dispatch("frontendWishlist/toggle", {
                product_id: product.id,
                toggle: toggle
            }).then((res) => {
            }).catch((err) => {
                if (err.response.status === 401) {
                    product.wishlist = false;
                    router.push({ name: "auth.login" });
                }
            });
        },
        parseNumber: function (value) {
            return appService.parseNumber(value);
        },
        addToCart: function (product) {
            if (!product) {
                return;
            }
            const stock = product.stock !== undefined && product.stock !== null && product.stock !== '' ? this.parseNumber(product.stock) : undefined;
            if (stock !== undefined && stock <= 0) {
                return;
            }

            const price = this.parseNumber(product.discounted_price ?? product.price ?? product.currency_price);
            const oldPrice = this.parseNumber(product.old_price ?? product.price ?? product.currency_price);
            let maximumPurchase = product.maximum_purchase_quantity !== undefined && product.maximum_purchase_quantity !== null ? this.parseNumber(product.maximum_purchase_quantity) : undefined;
            if ((maximumPurchase === undefined || maximumPurchase === 0) && stock !== undefined && stock > 0) {
                maximumPurchase = stock;
            }

            const payload = {
                name: product.name,
                product_id: product.id,
                image: product.cover || product.image,
                variation_names: product.variation_names || '',
                variation_id: product.variation_id || null,
                sku: product.sku || '',
                stock: stock !== undefined ? stock : 0,
                taxes: Array.isArray(product.taxes) ? product.taxes : [],
                shipping: product.shipping || {},
                quantity: 1,
                discount: this.parseNumber(product.discount),
                price: price,
                old_price: oldPrice,
                total_price: price,
                maximum_purchase_quantity: maximumPurchase || 0
            };

            if (product.isVariation || product.is_variation || product.has_variations) {
                router.push({ name: 'frontend.product.details', params: { slug: product.slug } });
                return;
            }

            this.$store.dispatch("frontendCart/lists", payload).then((res) => {
                alertService.success(this.$t('message.add_to_cart'));
            }).catch((err) => {
                alertService.error(this.$t('message.maximum_quantity'));
            });
        },
        formatPrice(value, currency) {
            if (!value) return '';
            const number = Number(value);
            if (isNaN(number)) return value;
            return number.toLocaleString('en-US') + ' ' + currency;
        }
    }
}
</script>