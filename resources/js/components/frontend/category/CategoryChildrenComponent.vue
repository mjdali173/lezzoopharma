<template>
    <LoadingComponent :props="loading" />
    <section class="py-8 sm:py-16">
        <div class="container">
            <!-- Breadcrumb -->
            <nav class="mb-6 sm:mb-8" v-if="parentCategory">
                <ol class="flex items-center gap-2 text-sm sm:text-base">
                    <li>
                        <router-link :to="{name: 'frontend.categories'}" class="text-primary hover:underline">
                            {{ $t('label.browse_by_categories') }}
                        </router-link>
                    </li>
                    <li class="text-gray-400">/</li>
                    <li class="text-gray-700 font-medium">{{ parentCategory.name }}</li>
                </ol>
            </nav>

            <h1 class="text-3xl sm:text-5xl font-bold mb-4 text-center" v-if="parentCategory">
                {{ parentCategory.name }}
            </h1>
            <p v-if="parentCategory && parentCategory.description" class="text-center text-gray-600 mb-8 max-w-3xl mx-auto">
                {{ parentCategory.description }}
            </p>
            
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4 sm:gap-6" v-if="children.length > 0">
                <div v-for="child in children" :key="child.id" @click="handleCategoryClick(child)"
                     class="cursor-pointer group">
                    <div class="w-full rounded-2xl shadow-md hover:shadow-xl transition-all duration-300">
                        <img class="w-full h-[150px] sm:h-[180px] object-cover block rounded-tl-2xl rounded-tr-2xl" 
                             :src="child.thumb" 
                             :alt="child.name">
                        <div class="p-3 sm:p-4 bg-white rounded-bl-2xl rounded-br-2xl">
                            <h3 class="text-base sm:text-lg font-semibold capitalize text-center group-hover:text-primary transition-colors">
                                {{ child.name }}
                            </h3>
                            <p v-if="child.description" class="text-xs sm:text-sm text-gray-500 text-center mt-1 line-clamp-2">
                                {{ child.description }}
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
import axios from "axios";
import ENV from "../../../config/env";

export default {
    name: "CategoryChildrenComponent",
    components: {
        LoadingComponent
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            parentCategory: null,
            children: [],
            ENV: ENV
        }
    },
    mounted() {
        this.loadCategoryData();
    },
    watch: {
        '$route.params.slug': function() {
            this.loadCategoryData();
        }
    },
    methods: {
        loadCategoryData() {
            const slug = this.$route.params.slug;
            this.loading.isActive = true;
            
            // Get all categories to find parent and children using new API endpoint
            axios.get('frontend/product-category/all', {
                params: {
                    paginate: 0,
                    order_column: "sort_order",
                    order_type: "asc",
                    status: 5
                }
            }).then(res => {
                const allCategories = res.data.data;
                // Find parent category by slug
                this.parentCategory = allCategories.find(cat => cat.slug === slug);
                
                if (this.parentCategory) {
                    // Find children of this category
                    this.children = allCategories.filter(cat => cat.parent_id === this.parentCategory.id)
                        .sort((a, b) => a.sort_order - b.sort_order);
                }
                
                this.loading.isActive = false;
            }).catch(err => {
                this.loading.isActive = false;
                console.error(err);
            });
        },
        handleCategoryClick(category) {
            // Always navigate to products page for children
            this.$router.push({
                name: 'frontend.product',
                query: { category: category.slug }
            });
        }
    }
}
</script>
