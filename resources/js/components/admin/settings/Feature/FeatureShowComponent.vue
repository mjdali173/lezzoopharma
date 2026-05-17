<template>
    <LoadingComponent :props="loading" />

    <div class="db-card db-tab-div active">
        <div class="db-card-header border-none">
            <h3 class="db-card-title">{{ $t('menu.features') }} - {{ $t('button.edit') }}</h3>
            <div class="db-card-filter">
                <a href="javascript:void(0)" @click="goBack" class="db-btn bg-primary text-white">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>{{ $t('button.back') }}</span>
                </a>
            </div>
        </div>

        <div class="db-card-body">
            <form @submit.prevent="save">
                <div class="form-row">
                    <div class="form-col-12">
                        <label for="title" class="db-field-title required">{{ $t("label.title") }}</label>
                        <input v-model="form.title" v-bind:class="errors.title ? 'invalid' : ''" type="text"
                            id="title" class="db-field-control">
                        <small class="db-field-alert" v-if="errors.title">{{ errors.title[0] }}</small>
                    </div>

                    <div class="form-col-12">
                        <label for="icon" class="db-field-title">{{ $t("label.icon") }}</label>
                        <input v-model="form.icon" v-bind:class="errors.icon ? 'invalid' : ''" type="text"
                            id="icon" class="db-field-control" placeholder="lab lab-line-heart">
                        <small class="db-field-alert" v-if="errors.icon">{{ errors.icon[0] }}</small>
                        <small class="text-xs text-gray-500 mt-1">{{ $t("label.icon_hint") }}</small>
                    </div>

                    <div class="form-col-12">
                        <label for="link" class="db-field-title">{{ $t("label.link") }} ({{ $t("label.optional") }})</label>
                        <input v-model="form.link" v-bind:class="errors.link ? 'invalid' : ''" type="text"
                            id="link" class="db-field-control" placeholder="https://example.com or /products">
                        <small class="db-field-alert" v-if="errors.link">{{ errors.link[0] }}</small>
                        <small class="text-xs text-gray-500 mt-1">{{ $t("label.link_hint") }}</small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required" for="active">{{ $t('label.status') }}</label>
                        <div class="db-field-radio-group">
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input :value="enums.statusEnum.ACTIVE" v-model="form.status" id="active"
                                        type="radio" class="custom-radio-field">
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="active" class="db-field-label">{{ $t('label.active') }}</label>
                            </div>
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input :value="enums.statusEnum.INACTIVE" v-model="form.status"
                                        type="radio" id="inactive" class="custom-radio-field">
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="inactive" class="db-field-label">{{ $t('label.inactive') }}</label>
                            </div>
                        </div>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label for="sort_order" class="db-field-title">{{ $t("label.sort_order") }}</label>
                        <input v-model="form.sort_order" v-bind:class="errors.sort_order ? 'invalid' : ''" type="number"
                            id="sort_order" class="db-field-control" min="0">
                        <small class="db-field-alert" v-if="errors.sort_order">{{ errors.sort_order[0] }}</small>
                    </div>

                    <div class="form-col-12" v-if="form.thumb">
                        <img class="w-32 h-20 object-cover rounded" :src="form.thumb" alt="Feature Image">
                    </div>

                    <div class="form-col-12">
                        <label for="image" class="db-field-title">{{ $t('label.image') }} (368px,232px)</label>
                        <input @change="changeImage" v-bind:class="errors.image ? 'invalid' : ''" id="image"
                            type="file" class="db-field-control" ref="imageProperty"
                            accept="image/png, image/jpeg, image/jpg">
                        <small class="db-field-alert" v-if="errors.image">{{ errors.image[0] }}</small>
                    </div>

                    <div class="form-col-12">
                        <label for="description" class="db-field-title">
                            {{ $t("label.description") }}
                        </label>
                        <textarea v-model="form.description"
                            v-bind:class="errors.description ? 'invalid' : ''" id="description"
                            class="db-field-control"></textarea>
                        <small class="db-field-alert" v-if="errors.description">{{ errors.description[0] }}</small>
                    </div>

                    <div class="form-col-12">
                        <div class="modal-btns">
                            <button type="button" class="modal-btn-outline" @click="goBack">
                                <i class="lab lab-fill-close-circle"></i>
                                <span>{{ $t('button.back') }}</span>
                            </button>

                            <button type="submit" class="db-btn py-2 text-white bg-primary">
                                <i class="lab lab-fill-save"></i>
                                <span>{{ $t('button.save') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</template>

<script>
import LoadingComponent from "../../components/LoadingComponent";
import statusEnum from "../../../../enums/modules/statusEnum";
import appService from "../../../../services/appService";
import alertService from "../../../../services/alertService";

export default {
    name: "FeatureShowComponent",
    components: {
        LoadingComponent,
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            enums: {
                statusEnum: statusEnum,
            },
            form: {
                title: "",
                description: "",
                icon: "",
                link: "",
                sort_order: 0,
                status: statusEnum.ACTIVE,
            },
            image: "",
            errors: {},
        };
    },
    computed: {
        feature: function () {
            return this.$store.getters["feature/show"];
        },
    },
    mounted() {
        this.loadFeature();
    },
    methods: {
        loadFeature: function () {
            this.loading.isActive = true;
            this.$store.dispatch("feature/show", this.$route.params.id).then((res) => {
                this.form = {
                    title: this.feature.title,
                    description: this.feature.description,
                    icon: this.feature.icon,
                    link: this.feature.link || "",
                    sort_order: this.feature.sort_order,
                    status: this.feature.status,
                    thumb: this.feature.thumb,
                };
                this.loading.isActive = false;
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err.response?.data?.message || 'Error loading feature');
                this.$router.push({ name: "admin.settings.feature.list" });
            });
        },
        changeImage: function (e) {
            this.image = e.target.files[0];
        },
        edit: function () {
            appService.modalShow();
            this.loading.isActive = true;
            this.$store.dispatch("feature/show", this.$route.params.id).then((res) => {
                this.form = {
                    title: this.feature.title,
                    description: this.feature.description,
                    icon: this.feature.icon,
                    link: this.feature.link || "",
                    sort_order: this.feature.sort_order,
                    status: this.feature.status,
                    thumb: this.feature.thumb,
                };
                this.loading.isActive = false;
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err.response.data.message);
            });
        },
        reset: function () {
            this.errors = {};
            this.form = {
                title: "",
                description: "",
                icon: "",
                link: "",
                sort_order: 0,
                status: statusEnum.ACTIVE,
            };
            if (this.$refs.imageProperty) {
                this.$refs.imageProperty.value = null;
            }
            this.image = "";
        },
        goBack: function () {
            this.$router.push({ name: "admin.settings.feature.list" });
        },
        save: function () {
            try {
                const fd = new FormData();
                fd.append("title", this.form.title);
                fd.append("description", this.form.description);
                fd.append("icon", this.form.icon);
                fd.append("link", this.form.link || "");
                fd.append("sort_order", this.form.sort_order);
                fd.append("status", this.form.status);
                if (this.image) {
                    fd.append("image", this.image);
                }
                fd.append("_method", "PUT");

                this.loading.isActive = true;
                this.$store.dispatch("feature/update", {
                    id: this.$route.params.id,
                    form: fd,
                }).then((res) => {
                    this.loading.isActive = false;
                    alertService.successFlip(0, this.$t("menu.features"));
                    if (this.$refs.imageProperty) {
                        this.$refs.imageProperty.value = null;
                    }
                    this.image = "";
                    this.errors = {};
                    this.$router.push({ name: "admin.settings.feature.list" });
                }).catch((err) => {
                    this.loading.isActive = false;
                    this.errors = err.response?.data?.errors || {};
                    alertService.error(err.response?.data?.message || 'Error saving feature');
                });
            } catch (err) {
                this.loading.isActive = false;
                alertService.error(err.message || 'An error occurred');
            }
        },
    },
};
</script>
