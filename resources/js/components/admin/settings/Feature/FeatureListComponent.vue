<template>
    <LoadingComponent :props="loading" />
    <div class="db-card db-tab-div active">
        <div class="db-card-header border-none">
            <h3 class="db-card-title">{{ $t('menu.features') }}</h3>
            <div class="db-card-filter">
                <TableLimitComponent :method="list" :search="props.search" :page="paginationPage" />
                <FeatureCreateComponent :props="props" />
            </div>
        </div>

        <div class="db-table-responsive">
            <table class="db-table stripe">
                <thead class="db-table-head">
                    <tr class="db-table-head-tr">
                        <th class="db-table-head-th">{{ $t("label.image") }}</th>
                        <th class="db-table-head-th">{{ $t("label.title") }}</th>
                        <th class="db-table-head-th">{{ $t("label.description") }}</th>
                        <th class="db-table-head-th">{{ $t("label.sort_order") }}</th>
                        <th class="db-table-head-th">{{ $t("label.status") }}</th>
                        <th class="db-table-head-th">{{ $t("label.action") }}</th>
                    </tr>
                </thead>
                <tbody class="db-table-body" v-if="features.length > 0">
                    <tr class="db-table-body-tr" v-for="feature in features" :key="feature">
                        <td class="db-table-body-td">
                            <img class="db-table-image" :src="feature.thumb" alt="feature image">
                        </td>
                        <td class="db-table-body-td">{{ feature.title }}</td>
                        <td class="db-table-body-td">{{ textShortener(feature.description, 30) }}</td>
                        <td class="db-table-body-td">{{ feature.sort_order }}</td>
                        <td class="db-table-body-td">
                            <span :class="statusClass(feature.status)">{{ enums.statusEnumArray[feature.status] }}</span>
                        </td>
                        <td class="db-table-body-td">
                            <a href="javascript:void(0)" @click="editFeature(feature.id)" title="Edit" class="db-table-action" style="cursor: pointer;">
                                <i class="fa-solid fa-pencil" style="font-size: 16px;"></i>
                            </a>
                            <SmIconDeleteComponent @click="destroy(feature.id)" />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="flex items-center justify-between border-t border-gray-200 px-4 py-6">
            <PaginationSMBox :pagination="pagination" :method="list" />
            <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
                <PaginationTextComponent :props="{ page: paginationPage }" />
                <PaginationBox :pagination="pagination" :method="list" />
            </div>
        </div>
    </div>
</template>

<script>
import LoadingComponent from "../../components/LoadingComponent";
import FeatureCreateComponent from "./FeatureCreateComponent";
import alertService from "../../../../services/alertService";
import PaginationTextComponent from "../../components/pagination/PaginationTextComponent";
import PaginationBox from "../../components/pagination/PaginationBox";
import PaginationSMBox from "../../components/pagination/PaginationSMBox";
import appService from "../../../../services/appService";
import statusEnum from "../../../../enums/modules/statusEnum";
import TableLimitComponent from "../../components/TableLimitComponent";
import SmIconDeleteComponent from "../../components/buttons/SmIconDeleteComponent";
import SmIconViewComponent from "../../components/buttons/SmIconViewComponent";

export default {
    name: "FeatureListComponent",
    components: {
        TableLimitComponent,
        PaginationSMBox,
        PaginationBox,
        PaginationTextComponent,
        FeatureCreateComponent,
        LoadingComponent,
        SmIconDeleteComponent,
        SmIconViewComponent,
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            enums: {
                statusEnum: statusEnum,
                statusEnumArray: {
                    [statusEnum.ACTIVE]: this.$t("label.active"),
                    [statusEnum.INACTIVE]: this.$t("label.inactive"),
                },
            },
            props: {
                form: {
                    title: "",
                    description: "",
                    icon: "",
                    link: "",
                    sort_order: 0,
                    status: statusEnum.ACTIVE,
                },
                search: {
                    paginate: 1,
                    page: 1,
                    per_page: 10,
                    order_column: "sort_order",
                    order_type: "asc",
                },
            },
        };
    },
    mounted() {
        this.list();
    },
    computed: {
        features: function () {
            return this.$store.getters["feature/lists"];
        },
        pagination: function () {
            return this.$store.getters["feature/pagination"];
        },
        paginationPage: function () {
            return this.$store.getters["feature/page"];
        },
    },
    methods: {
        statusClass: function (status) {
            return appService.statusClass(status);
        },
        textShortener: function (text, number = 30) {
            return appService.textShortener(text, number);
        },
        list: function (page = 1) {
            console.log('Calling feature list...');
            this.loading.isActive = true;
            this.props.search.page = page;
            this.$store.dispatch("feature/lists", this.props.search).then((res) => {
                console.log('Features loaded:', res.data);
                console.log('Store state:', this.$store.getters["feature/lists"]);
                this.loading.isActive = false;
            }).catch((err) => {
                console.error('Error loading features:', err);
                this.loading.isActive = false;
            });
        },
        destroy: function (id) {
            appService.destroyConfirmation().then((res) => {
                try {
                    this.loading.isActive = true;
                    this.$store.dispatch("feature/destroy", {
                        id: id,
                        search: this.props.search,
                    }).then((res) => {
                        this.loading.isActive = false;
                        alertService.successFlip(null, this.$t("menu.features"));
                    }).catch((err) => {
                        this.loading.isActive = false;
                        alertService.error(err.response.data.message);
                    });
                } catch (err) {
                    this.loading.isActive = false;
                    alertService.error(err.response.data.message);
                }
            }).catch((err) => {
                this.loading.isActive = false;
            });
        },
        editFeature: function (id) {
            this.$router.push({
                name: 'admin.settings.feature.show',
                params: { id: id }
            });
        },
    },
};
</script>
