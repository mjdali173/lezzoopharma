<template>
    <LoadingComponent :props="loading" />
    <SmModalCreateComponent :props="addButton" />

    <div id="modal" class="modal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3 class="modal-title">{{ $t('menu.features') }}</h3>
                <button class="modal-close fa-solid fa-xmark text-xl text-slate-400 hover:text-red-500"
                    @click="reset"></button>
            </div>
            <div class="modal-body">
                <form @submit.prevent="save">
                    <div class="form-row">
                        <div class="form-col-12">
                            <label for="title" class="db-field-title required">{{ $t("label.title") }}</label>
                            <input v-model="props.form.title" v-bind:class="errors.title ? 'invalid' : ''" type="text"
                                id="title" class="db-field-control">
                            <small class="db-field-alert" v-if="errors.title">{{ errors.title[0] }}</small>
                        </div>

                        <div class="form-col-12">
                            <label for="icon" class="db-field-title">{{ $t("label.icon") }}</label>
                            <input v-model="props.form.icon" v-bind:class="errors.icon ? 'invalid' : ''" type="text"
                                id="icon" class="db-field-control" placeholder="lab lab-line-heart">
                            <small class="db-field-alert" v-if="errors.icon">{{ errors.icon[0] }}</small>
                            <small class="text-xs text-gray-500 mt-1">{{ $t("label.icon_hint") }}</small>
                        </div>

                        <div class="form-col-12">
                            <label for="link" class="db-field-title">{{ $t("label.link") }} ({{ $t("label.optional") }})</label>
                            <input v-model="props.form.link" v-bind:class="errors.link ? 'invalid' : ''" type="text"
                                id="link" class="db-field-control" placeholder="https://example.com or /products">
                            <small class="db-field-alert" v-if="errors.link">{{ errors.link[0] }}</small>
                            <small class="text-xs text-gray-500 mt-1">{{ $t("label.link_hint") }}</small>
                        </div>

                        <div class="form-col-12 sm:form-col-6">
                            <label class="db-field-title required" for="active">{{ $t('label.status') }}</label>
                            <div class="db-field-radio-group">
                                <div class="db-field-radio">
                                    <div class="custom-radio">
                                        <input :value="enums.statusEnum.ACTIVE" v-model="props.form.status" id="active"
                                            type="radio" class="custom-radio-field">
                                        <span class="custom-radio-span"></span>
                                    </div>
                                    <label for="active" class="db-field-label">{{ $t('label.active') }}</label>
                                </div>
                                <div class="db-field-radio">
                                    <div class="custom-radio">
                                        <input :value="enums.statusEnum.INACTIVE" v-model="props.form.status"
                                            type="radio" id="inactive" class="custom-radio-field">
                                        <span class="custom-radio-span"></span>
                                    </div>
                                    <label for="inactive" class="db-field-label">{{ $t('label.inactive') }}</label>
                                </div>
                            </div>
                        </div>

                        <div class="form-col-12 sm:form-col-6">
                            <label for="sort_order" class="db-field-title">{{ $t("label.sort_order") }}</label>
                            <input v-model="props.form.sort_order" v-bind:class="errors.sort_order ? 'invalid' : ''" type="number"
                                id="sort_order" class="db-field-control" min="0">
                            <small class="db-field-alert" v-if="errors.sort_order">{{ errors.sort_order[0] }}</small>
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
                            <textarea v-model="props.form.description"
                                v-bind:class="errors.description ? 'invalid' : ''" id="description"
                                class="db-field-control"></textarea>
                            <small class="db-field-alert" v-if="errors.description">{{ errors.description[0] }}</small>
                        </div>

                        <div class="form-col-12">
                            <div class="modal-btns">
                                <button type="button" class="modal-btn-outline modal-close" @click="reset">
                                    <i class="lab lab-fill-close-circle"></i>
                                    <span>{{ $t('button.close') }}</span>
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
    </div>
</template>

<script>
import SmModalCreateComponent from "../../components/buttons/SmModalCreateComponent";
import LoadingComponent from "../../components/LoadingComponent";
import statusEnum from "../../../../enums/modules/statusEnum";
import alertService from "../../../../services/alertService";
import appService from "../../../../services/appService";

export default {
    name: "FeatureCreateComponent",
    components: {
        SmModalCreateComponent,
        LoadingComponent,
    },
    props: ["props"],
    data() {
        return {
            loading: {
                isActive: false,
            },
            enums: {
                statusEnum: statusEnum,
            },
            errors: {},
            image: "",
            addButton: {
                title: this.$t("button.add_feature"),
            },
        };
    },
    methods: {
        changeImage: function (e) {
            this.image = e.target.files[0];
        },
        reset: function () {
            appService.modalHide();
            this.$store.dispatch("feature/reset").then().catch();
            this.errors = {};
            this.$props.props.form = {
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
        save: function () {
            try {
                const fd = new FormData();
                fd.append("title", this.props.form.title);
                fd.append("description", this.props.form.description);
                fd.append("icon", this.props.form.icon);
                fd.append("link", this.props.form.link || "");
                fd.append("sort_order", this.props.form.sort_order);
                fd.append("status", this.props.form.status);
                if (this.image) {
                    fd.append("image", this.image);
                }

                this.loading.isActive = true;
                this.$store.dispatch("feature/save", {
                    form: fd,
                    search: this.props.search,
                }).then((res) => {
                    appService.modalHide();
                    this.loading.isActive = false;
                    alertService.successFlip(1, this.$t("menu.features"));
                    this.props.form = {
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
                    this.errors = {};
                }).catch((err) => {
                    this.loading.isActive = false;
                    this.errors = err.response.data.errors;
                });
            } catch (err) {
                this.loading.isActive = false;
                alertService.error(err);
            }
        },
    },
};
</script>
