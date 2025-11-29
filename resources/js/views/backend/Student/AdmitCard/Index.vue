<template>
    <div class="card">
        <div class="card-body min-height">
            <form v-on:submit.prevent="search" class="col-12 row mb-3">
                <!------------ Single Input ------------>
                <SelectSearch title="All Session" field="academic_session_id" :datas="$root.global.sessions" val="id"
                    val_title="name" />
                <!------------ Single Input ------------>
                <SelectSearch v-show="!$root.institution_id" title="All Institution" field="institution_id"
                    :datas="$root.global.institutions" val="id" val_title="name" />
                <!------------ Single Input ------------>
                <SelectSearch title="All Institution Category" field="institution_category_id"
                    :datas="$root.global.institution_categories" val="id" val_title="name" />
                <!------------ Single Input ------------>
                <SelectSearch title="All Campus" field="campus_id" :datas="campuses_filter(search_data.institution_id)"
                    val="id" val_title="name" />
                <!------------ Single Input ------------>
                <SelectSearch title="All Shift" field="shift_id" :datas="shift_filter(search_data.institution_id)"
                    val="shift_id" val_title="shift_name" />
                <!------------ Single Input ------------>
                <SelectSearch title="All Medium" field="medium_id" :datas="medium_filter(search_data.institution_id)"
                    val="medium_id" val_title="medium_name" />

                <div style="width: 100%;"></div>
                <!------------ Single Input ------------>
                <SelectSearch title="All Academic Class" field="academic_class_id"
                    :datas="class_filter(search_data.institution_id)" val="academic_class_id" val_title="class_name" />
                <!------------ Single Input ------------>
                <SelectSearch title="All Group" field="group_id" :datas="group_filter(search_data.institution_id)"
                    val="group_id" val_title="group_name" />
                <!------------ Single Input ------------>
                <SelectSearch title="All Section" field="section_id" :datas="section_filter(search_data.institution_id)"
                    val="section_id" val_title="section_name" />

                <Search :fields_name="fields_name" />
            </form>

            <!-- BaseTable -->
            <base-table :data="table.datas" :columns="table.columns" :routes="table.routes">
                <template v-slot:[`depend_heads`]="row">
                    <td>
                        <span v-if="row.item.depend_head_names && row.item.depend_head_names.length > 0">
                            <span class="badge bg-primary me-1 mb-1" v-for="(head, index) in row.item.depend_head_names"
                                :key="index">
                                {{ head }}
                            </span>
                        </span>
                        <span v-else class="text-muted">No depend heads</span>
                    </td>
                </template>
                <template v-slot:[`status`]="row">
                    <td>
                        <span class="badge" :class="row.item.status ? 'bg-success' : 'bg-danger'">
                            {{ row.item.status ? "Active" : "Inactive" }}
                        </span>
                    </td>
                </template>
            </base-table>

            <!-- Pagination -->
            <div class="box-footer clearfix">
                <Pagination :url="model" :search_data="search_data" v-if="!$root.tableSpinner" />
            </div>
            <!-- Pagination -->
        </div>
    </div>
</template>

<script>
    // define model name
    const model = "admitCard";

    // Add Or Back
    const addOrBack = {
        route: model + ".create",
        title: "Admit Card",
        icon: "plus-circle",
    };

    // define table coloumn show in datatable / datalist
    const tableColumns = [
        { field: "institution.name", title: "Institution", subfield: "name" },
        { field: "institution_category.name", title: "Inst. Category", subfield: "name" },
        { field: "academic_session.name", title: "Session", subfield: "name" },
        { field: "campus.name", title: "Campus", subfield: "name" },
        { field: "shift.name", title: "Shift", subfield: "shift_name" },
        { field: "medium.name", title: "Medium", subfield: "medium_name" },
        { field: "academic_class.name", title: "Class", subfield: "class_name" },
        { field: "group.name", title: "Group", subfield: "group_name" },
        { field: "section.name", title: "Section", subfield: "section_name" },
        { field: "name", title: "Name" },
        { field: "depend_heads", title: "Depend Heads" },
        { field: "issue_date", title: "Issue Date", date: true },
        { field: "expired_date", title: "Expired Date", date: true },
        { field: "status", title: "Status" },
    ];

    //json fields for export excel
    const json_fields = {
        "Institution": "institution.name",
        "Institution Category": "institution_category.name",
        "Session": "academic_session.name",
        "Campus": "campus.name",
        "Shift": "shift.shift_name",
        "Medium": "medium.medium_name",
        "Class": "academic_class.class_name",
        "Group": "group.group_name",
        "Section": "section.section_name",
        "Admit Card Name": "name",
        "Issue Date": "issue_date",
        "Expired Date": "expired_date",
        "Status": "status",
        "Created at": "created_at",
    };

    export default {
        data() {
            return {
                model: model,
                json_fields: json_fields,
                fields_name: {
                    0: "Select One",
                    name: "Name",
                    issue_date: "Issue Date",
                    expired_date: "Expired Date"
                },
                search_data: {
                    pagination: 10,
                    field_name: 0,
                    value: "",
                    institution_id: "",
                    institution_category_id: "",
                    academic_session_id: "",
                    campus_id: "",
                    shift_id: "",
                    medium_id: "",
                    academic_class_id: "",
                    group_id: "",
                    section_id: "",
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
        watch: {
            'search_data.institution_id': function (newVal) {
                // Reset dependent filters when institution changes
                this.search_data.campus_id = "";
                this.search_data.shift_id = "";
                this.search_data.medium_id = "";
                this.search_data.academic_class_id = "";
                this.search_data.group_id = "";
                this.search_data.section_id = "";
            }
        },
        async created() {
            this.getRouteName(this.model);
            this.setBreadcrumbs(this.model, "index", "Admit Card", addOrBack);
            await this.get_paginate_data(this.model, this.search_data);
        },
    };
</script>

<style scoped>
    .min-height {
        min-height: 500px;
    }

    .badge {
        font-size: 0.7rem;
        padding: 0.3em 0.6em;
    }
</style>
