<template>
    <section class="py-8 sm:py-16" v-if="features.length > 0">
        <div class="container">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6">
                <template v-for="feature in features" :key="feature.id">
                    <!-- External Link -->
                    <a 
                        v-if="feature.link && isExternalLink(feature.link)"
                        :href="feature.link"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="bg-white rounded-2xl p-6 sm:p-8 shadow-md hover:shadow-xl transition-all duration-300 text-center group cursor-pointer">
                        <!-- Icon or Image -->
                        <div class="mb-4 sm:mb-6">
                            <div v-if="feature.icon" class="flex justify-center">
                                <i :class="feature.icon" class="text-5xl sm:text-6xl text-primary group-hover:scale-110 transition-transform duration-300"></i>
                            </div>
                            <div v-else-if="feature.thumb" class="flex justify-center">
                                <img :src="feature.thumb" :alt="feature.title" class="w-16 h-16 sm:w-20 sm:h-20 object-contain group-hover:scale-110 transition-transform duration-300">
                            </div>
                        </div>
                        
                        <!-- Title -->
                        <h3 class="text-lg sm:text-xl font-bold text-gray-800 mb-2 sm:mb-3 group-hover:text-primary transition-colors">
                            {{ feature.title }}
                        </h3>
                        
                        <!-- Description -->
                        <p v-if="feature.description" class="text-sm sm:text-base text-gray-600 leading-relaxed">
                            {{ feature.description }}
                        </p>
                    </a>

                    <!-- Internal Link (Router) -->
                    <router-link 
                        v-else-if="feature.link && !isExternalLink(feature.link)"
                        :to="feature.link"
                        class="bg-white rounded-2xl p-6 sm:p-8 shadow-md hover:shadow-xl transition-all duration-300 text-center group cursor-pointer">
                        <!-- Icon or Image -->
                        <div class="mb-4 sm:mb-6">
                            <div v-if="feature.icon" class="flex justify-center">
                                <i :class="feature.icon" class="text-5xl sm:text-6xl text-primary group-hover:scale-110 transition-transform duration-300"></i>
                            </div>
                            <div v-else-if="feature.thumb" class="flex justify-center">
                                <img :src="feature.thumb" :alt="feature.title" class="w-16 h-16 sm:w-20 sm:h-20 object-contain group-hover:scale-110 transition-transform duration-300">
                            </div>
                        </div>
                        
                        <!-- Title -->
                        <h3 class="text-lg sm:text-xl font-bold text-gray-800 mb-2 sm:mb-3 group-hover:text-primary transition-colors">
                            {{ feature.title }}
                        </h3>
                        
                        <!-- Description -->
                        <p v-if="feature.description" class="text-sm sm:text-base text-gray-600 leading-relaxed">
                            {{ feature.description }}
                        </p>
                    </router-link>

                    <!-- No Link -->
                    <div 
                        v-else
                        class="bg-white rounded-2xl p-6 sm:p-8 shadow-md hover:shadow-xl transition-all duration-300 text-center group">
                        <!-- Icon or Image -->
                        <div class="mb-4 sm:mb-6">
                            <div v-if="feature.icon" class="flex justify-center">
                                <i :class="feature.icon" class="text-5xl sm:text-6xl text-primary group-hover:scale-110 transition-transform duration-300"></i>
                            </div>
                            <div v-else-if="feature.thumb" class="flex justify-center">
                                <img :src="feature.thumb" :alt="feature.title" class="w-16 h-16 sm:w-20 sm:h-20 object-contain group-hover:scale-110 transition-transform duration-300">
                            </div>
                        </div>
                        
                        <!-- Title -->
                        <h3 class="text-lg sm:text-xl font-bold text-gray-800 mb-2 sm:mb-3 group-hover:text-primary transition-colors">
                            {{ feature.title }}
                        </h3>
                        
                        <!-- Description -->
                        <p v-if="feature.description" class="text-sm sm:text-base text-gray-600 leading-relaxed">
                            {{ feature.description }}
                        </p>
                    </div>
                </template>
            </div>
        </div>
    </section>
</template>

<script>
import statusEnum from "../../../enums/modules/statusEnum";
import axios from "axios";

export default {
    name: "FeaturesComponent",
    data() {
        return {
            features: [],
        };
    },
    mounted() {
        this.loadFeatures();
    },
    methods: {
        isExternalLink(link) {
            if (!link) return false;
            return link.startsWith('http://') || link.startsWith('https://');
        },
        loadFeatures() {
            axios.get('frontend/feature', {
                params: {
                    paginate: 0,
                    order_column: "sort_order",
                    order_type: "asc",
                    status: statusEnum.ACTIVE
                }
            }).then(res => {
                this.features = res.data.data;
            }).catch((err) => {
                console.error('Error loading features:', err);
            });
        }
    }
};
</script>
