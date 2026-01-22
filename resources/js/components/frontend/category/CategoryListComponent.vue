<template>
    <LoadingComponent :props="loading" />
    <section class="py-8 sm:py-16">
        <div class="container">
            <h1 class="text-3xl sm:text-5xl font-bold mb-8 text-center">{{ $t('label.browse_by_categories') }}</h1>
            
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4 sm:gap-6" v-if="categories.length > 0">
                <div v-for="category in categories" :key="category.id" @click="handleCategoryClick(category)"
                     class="cursor-pointer group">
                    <div class="w-full rounded-2xl shadow-md hover:shadow-xl transition-all duration-300">
                        <img class="w-full h-[150px] sm:h-[180px] object-cover block rounded-tl-2xl rounded-tr-2xl" 
                             :src="category.thumb" 
                             :alt="category.name">
                        <div class="p-3 sm:p-4 bg-white rounded-bl-2xl rounded-br-2xl">
                            <h3 class="text-base sm:text-lg font-semibold capitalize text-center group-hover:text-primary transition-colors">
                                {{ category.name }}
                            </h3>
                            <p v-if="category.description" class="text-xs sm:text-sm text-gray-500 text-center mt-1 line-clamp-2">
                                {{ category.description }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div v-else class="text-center py-16">
                <div class="max-w-[300px] mx-auto">
                    <img class="w-full h-full" :src="ENV.API_URL+'/images/default/not-found/not_found.png'" alt="Not Found">
                </div>
                <p class="text-lg mt-4 text-gray-600">{{ $t('message.no_data_found') }}</p>
            </div>
        </div>
    </section>
</template>

<script>
import LoadingComponent from "../components/LoadingComponent";
import statusEnum from "../../../enums/modules/statusEnum";
import ENV from "../../../config/env";
import axios from "axios";

export default {
    name: "CategoryListComponent",
    components: {
        LoadingComponent
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            categories: [],
            ENV: ENV
        }
    },
    mounted() {
        this.loadCategories();
    },
    methods: {
        loadCategories() {
            this.loading.isActive = true;
            // Get all categories with children using new API endpoint
            axios.get('frontend/product-category/all', {
                params: {
                    paginate: 0,
                    order_column: "sort_order",
                    order_type: "asc",
                    status: statusEnum.ACTIVE
                }
            }).then(res => {
                const allCategories = res.data.data;
                // Filter only parent categories (those without parent_id)
                this.categories = allCategories.filter(cat => !cat.parent_id)
                    .map(parent => {
                        // Add children to each parent
                        parent.children = allCategories.filter(cat => cat.parent_id === parent.id)
                            .sort((a, b) => a.sort_order - b.sort_order);
                        return parent;
                    })
                    .sort((a, b) => a.sort_order - b.sort_order);
                    
                this.loading.isActive = false;
            }).catch((err) => {
                this.loading.isActive = false;
            });
        },
        handleCategoryClick(category) {
            // Check if category has children by checking if children property exists and has items
            if (category.children && category.children.length > 0) {
                // Navigate to category children page
                this.$router.push({
                    name: 'frontend.category.children',
                    params: { slug: category.slug }
                });
            } else {
                // Navigate to products page
                this.$router.push({
                    name: 'frontend.product',
                    query: { category: category.slug }
                });
            }
        }
    }
}
</script>
