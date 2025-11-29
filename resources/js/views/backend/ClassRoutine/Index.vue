<template>
    <div class="card">
        <div class="card-body min-height">
            <!-- Search Form -->
            <form v-on:submit.prevent="search" class="col-12 row mb-3">
                <Search :fields_name="fields_name" />
            </form>

            <!-- BaseTable -->
            <base-table :data="table.datas" :columns="table.columns" :routes="table.routes">
                <template v-slot:[`institution`]="row">
                    <td>
                        {{ row.item.institution?.name }}
                    </td>
                </template>
                <template v-slot:[`academic_class`]="row">
                    <td>
                        {{ row.item.academic_class?.name }}
                    </td>
                </template>
                <template v-slot:[`title`]="row">
                    <td>
                        <a @click="$bvModal.show('view-bus'), (view_class = row.item)" href="javascript:void(0)">
                            {{ row.item.title }}
                        </a>
                    </td>
                </template>

                <template v-slot:[`file`]="row">
                    <td class="text-center">
                        <template v-if="row.item.file">
                            <a class="btn btn-outline-primary btn-xs" :href="`/public/storage/${row.item.file}`"
                                target="_blank">
                                <i class="bx bxs-show"></i>
                            </a>
                            <a class="btn btn-outline-success btn-xs ml-3" :href="`/public/storage/${row.item.file}`" download>
                                <i class="bx bxs-download"></i>
                            </a>
                        </template>
                        <small v-else>No File</small>
                    </td>
                </template>
            </base-table>

            <!-- Pagination -->
            <div class="box-footer clearfix">
                <Pagination :url="model" :search_data="search_data" v-if="!$root.tableSpinner" />
            </div>
        </div>

        <!-- View Modal -->
        <b-modal id="view-bus" size="lg" title="Bus Details">
            <div class="col-12">
                <table class="table table-bordered table-hover">
                    <tr>
                        <th style="width: 20%">Title</th>
                        <td>{{ view_class.title }}</td>
                    </tr>
                    <tr>
                        <th>File</th>
                        <td>
                            <template v-if="view_class.file">
                                <a class="btn btn-outline-primary btn-xs" :href="view_class.file" target="_blank">
                                    <i class="bx bxs-show"></i>
                                </a>
                                <a class="btn btn-outline-success btn-xs ml-3" :href="view_class.file"
                                    download="download">
                                    <i class="bx bxs-download"></i>
                                </a>
                            </template>
                            <small v-else>No File</small>
                        </td>
                    </tr>
                </table>
            </div>
        </b-modal>
    </div>
</template>

<script>
    // define model name
    const model = "class";

    // Add Or Back
    const addOrBack = {
        route: model + ".create",
        title: model,
        icon: "plus-circle",
    };

    // define table columns
    const tableColumns = [
        { field: "institution", title: "Institution" },
        { field: "academic_class", title: "Class" },
        { field: "title", title: "Title" },
        {
            field: "file",
            title: "File",
            align: "center",
            width: "15%",
        },
    ];

    // json fields for export
    const json_fields = {
        Title: "title",
        File: "file",
    };

    export default {
        data() {
            return {
                model: model,
                json_fields: json_fields,
                view_class: {},
                fields_name: { 0: "Select One", title: "Title" },
                search_data: {
                    pagination: 10,
                    field_name: "title",
                    value: "",
                },
                table: {
                    columns: tableColumns,
                    routes: {},
                    datas: [],
                    meta: [],
                    links: [],
                },
            };
        },
        methods: {
            destroy(id) {
                this.destroy_data(this.model, id, this.search_data);
            },
            search() {
                this.$route.query.page = "";
                this.get_paginate_data(this.model, this.search_data);
            },
        },
        async created() {
            this.getRouteName(this.model);
            this.setBreadcrumbs(this.model, "index", null, addOrBack);
            await this.get_paginate_data(this.model, this.search_data);
        },
    };
</script>

