<template>
    <form v-if="!$root.spinner" v-on:submit.prevent="submit" id="form" class="row">
        <div class="col-xl-9">
            <div class="card border">
                <div class="card-body p-3">
                    <div class="row g-3">
                        <!------------ Single Input ------------>
                        <SelectCustom v-show="!$root.institution_id" title="Institution" field="institution_id"
                            :req="true" :datas="$root.global.institutions" col="4" class="mb-3" val="id"
                            val_title="name" />
                        <!------------ Single Input ------------>
                        <SelectCustom v-show="!data.id" title="Institution Category" field="institution_category_id"
                            :datas="$root.global.institution_categories" :req="true" col="4" class="mb-3" val="id"
                            val_title="name" />
                        <!------------ Single Input ------------>
                        <SelectCustom title="Session" field="academic_session_id" :datas="sessions_filter(
                            data.id
                                ? data.academic_class?.institution_category_id
                                : data.institution_category_id
                        )
                            " :req="true" col="4" class="mb-3" val="id" val_title="name" />
                        <!------------ Single Input ------------>
                        <SelectCustom title="Campus" field="campus_id" :req="true"
                            :datas="campuses_filter(data.institution_id)" col="4" class="mb-3" val="id"
                            val_title="name" />
                        <!------------ Single Input ------------>
                        <SelectCustom title="Shift" field="shift_id" :req="true"
                            :datas="shift_filter(data.institution_id)" col="4" class="mb-3" val="shift_id"
                            val_title="shift_name" />
                        <!------------ Single Input ------------>
                        <SelectCustom title="Medium" field="medium_id" :req="true"
                            :datas="medium_filter(data.institution_id)" col="4" class="mb-3" val="medium_id"
                            val_title="medium_name" />
                        <!------------ Single Input ------------>
                        <SelectCustom title="Academic Class" field="academic_class_id" :req="true"
                            :datas="category_classes_filter(data.institution_id, data.institution_category_id)" col="4"
                            class="mb-3" val="academic_class_id" val_title="class_name" />
                        <!------------ Single Input ------------>
                        <SelectCustom title="Group" field="group_id" :req="true"
                            :datas="group_filter(data.institution_id)" col="4" class="mb-3" val="group_id"
                            val_title="group_name" />
                        <!------------ Single Input ------------>
                        <SelectCustom title="Section" field="section_id" :req="true"
                            :datas="section_filter(data.institution_id)" col="4" class="mb-3" val="section_id"
                            val_title="section_name" />

                        <SelectCustom title="Exam" field="exam_id" :req="true" :datas="$root.global.exam" :col="6"
                            class="pe-0" val="id" val_title="name" />

                        <!------------ Single Input ------------>
                        <Input title="Admit Card Name" field="name" :req="true" />

                        <!-- Depend Head Multiple Select -->
                        <div class="col-6">
                            <div class="depend-head-checkbox-container" style="margin-top: -10px;">
                                <label class="form-label">Depend On <span class="text-danger">*</span></label>
                                <button type="button" class="btn btn-sm btn-outline-secondary w-100"
                                    @click="toggleDependHeadDropdown">
                                    Select Depend Heads
                                    <i class="bx"
                                        :class="dependHeadDropdownOpen ? 'bx-chevron-up' : 'bx-chevron-down'"></i>
                                </button>

                                <div v-if="dependHeadDropdownOpen"
                                    class="checkbox-dropdown border _vue-flash-msg-bodybg-white">
                                    <div class="checkbox-search mb-2">
                                        <input type="text" v-model="dependHeadSearch"
                                            placeholder="Search account heads..." class="form-control form-control-sm">
                                    </div>
                                    <div class="checkbox-options" style="max-height: 200px; overflow-y: auto;">
                                        <div v-for="option in filteredAccountHeadOptions" :key="option.id"
                                            class="form-check">
                                            <input class="form-check-input" type="checkbox" :id="`depend-${option.id}`"
                                                :value="option.id" :checked="isDependHeadSelected(option.id)"
                                                @change="toggleDependHeadSelection(option.id, $event)">
                                            <label class="form-check-label" :for="`depend-${option.id}`">
                                                {{ option.name || option.name_en }}
                                            </label>
                                        </div>
                                    </div>
                                    <div class="checkbox-actions p-2 border-top">
                                        <button type="button" class="btn btn-sm btn-primary"
                                            @click="selectAllDependHeads">
                                            Select All
                                        </button>
                                        <button type="button" class="btn btn-sm btn-secondary ms-1"
                                            @click="clearAllDependHeads">
                                            Clear
                                        </button>
                                    </div>
                                </div>

                                <div v-if="data.depend_head_ids && data.depend_head_ids.length > 0"
                                    class="selected-depend-heads mt-2">
                                    <span class="badge bg-primary me-1 mb-1"
                                        v-for="(selected, idx) in getSelectedDependHeadNames()" :key="idx">
                                        {{ selected.name }}
                                        <i class="bx bx-x ms-1" style="cursor: pointer;"
                                            @click="removeDependHead(selected.id)"></i>
                                    </span>
                                </div>
                                <div v-if="validation.hasError('data.depend_head_ids')" class="text-danger small mt-1">
                                    {{ validation.firstError('data.depend_head_ids') }}
                                </div>
                            </div>
                        </div>

                        <!-- Single Input -->
                        <div class="col-6">
                            <Label title="Issue Date" :req="true" :condition="validation.hasError('data.issue_date')"
                                :msg="validation.firstError('data.issue_date')" />

                            <input type="date" class="form-control form-control-sm" v-model="data.issue_date"
                                placeholder="Select Date" />
                        </div>

                        <div class="col-6">
                            <Label title="Expired Date" :req="true"
                                :condition="validation.hasError('data.expired_date')"
                                :msg="validation.firstError('data.expired_date')" />

                            <input type="date" class="form-control form-control-sm" v-model="data.expired_date"
                                placeholder="Select Date" />
                        </div>

                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT SIDE -->
        <div class="col-xl-3">
            <ButtonStatus />
        </div>
    </form>
</template>

<script>
    import Radio from "./../../../../components/backend/elements/Form/Radio";

    // define model name
    const model = "admitCard";

    // Add Or Back
    const addOrBack = {
        route: model + ".index",
        title: "Admit Card",
        icon: "left-arrow-alt",
    };

    export default {
        components: { Radio },
        data() {
            return {
                model: model,
                submitType: "",
                data: {
                    institution_id: null,
                    institution_category_id: null,
                    academic_session_id: null,
                    campus_id: null,
                    shift_id: null,
                    medium_id: null,
                    academic_class_id: null,
                    group_id: null,
                    exam_id: null,
                    section_id: null,
                    name: "",
                    issue_date: null,
                    expired_date: null,
                    depend_head_ids: [],
                },
                dependHeadDropdownOpen: false,
                dependHeadSearch: "",
            };
        },
        computed: {
            // Get account heads from global data
            accountHeadOptions() {
                return this.$root.global.account_heads || [];
            },

            // Filter account head options based on search term
            filteredAccountHeadOptions() {
                const searchTerm = (this.dependHeadSearch || '').toLowerCase();
                if (!searchTerm) return this.accountHeadOptions;

                return this.accountHeadOptions.filter(option => {
                    const name = option.name_en || option.name || '';
                    return name.toLowerCase().includes(searchTerm);
                });
            },
        },
        methods: {
            // Toggle the depend head dropdown
            toggleDependHeadDropdown() {
                this.dependHeadDropdownOpen = !this.dependHeadDropdownOpen;
            },

            // Check if a depend head is selected
            isDependHeadSelected(optionId) {
                return this.data.depend_head_ids.includes(optionId);
            },

            // Toggle selection of a depend head
            toggleDependHeadSelection(optionId, event) {
                if (event.target.checked) {
                    // Add the option if checked
                    if (!this.data.depend_head_ids.includes(optionId)) {
                        this.data.depend_head_ids.push(optionId);
                    }
                } else {
                    // Remove the option if unchecked
                    const index = this.data.depend_head_ids.indexOf(optionId);
                    if (index !== -1) {
                        this.data.depend_head_ids.splice(index, 1);
                    }
                }
            },

            // Get selected depend head names for display
            getSelectedDependHeadNames() {
                return this.accountHeadOptions
                    .filter(option => this.data.depend_head_ids.includes(option.id))
                    .map(option => ({
                        id: option.id,
                        name: option.name_en || option.name
                    }));
            },

            // Select all depend heads
            selectAllDependHeads() {
                this.data.depend_head_ids = this.accountHeadOptions.map(option => option.id);
            },

            // Clear all selected depend heads
            clearAllDependHeads() {
                this.data.depend_head_ids = [];
            },

            // Remove a specific depend head
            removeDependHead(optionId) {
                const index = this.data.depend_head_ids.indexOf(optionId);
                if (index !== -1) {
                    this.data.depend_head_ids.splice(index, 1);
                }
            },

            submit: function () {
                this.$validate().then((res) => {
                    const error = this.validation.countErrors();
                    // If there is an error
                    if (error > 0) {
                        this.notify(error, "validate");
                        return false;
                    }

                    // If there is no error
                    if (res) {
                        if (this.data.id) {
                            this.update(this.model, this.data, this.data.id);
                        } else {
                            this.store(this.model, this.data, this.submitType);
                        }
                    }
                });
            },

            // Async Data
            async asyncData() {
                let page = "create";

                if (this.$route.params.id) {
                    page = "edit";

                    try {
                        this.$root.spinner = true;

                        // Fetch admit card manually
                        const res = await axios.get(`/${this.model}/${this.$route.params.id}`);
                        this.data = res.data.data;


                    } catch (error) {
                        console.error("Failed to fetch admit card:", error);
                    } finally {
                        this.$root.spinner = false;
                    }
                }

                // Set breadcrumbs
                this.setBreadcrumbs(this.model, page, "Admit Card", addOrBack);
            },

        },
        watch: {
            $route: {
                handler: "asyncData",
                immediate: true,
            },
        },

        // ================== validation rule for form ==================
        validators: {
            "data.academic_session_id": function (value = null) {
                return Validator.value(value).required("Session is required");
            },
            "data.academic_class_id": function (value = null) {
                return Validator.value(value).required("Academic Class is required");
            },
            "data.name": function (value = null) {
                return Validator.value(value).required("Name is required");
            },
            "data.issue_date": function (value = null) {
                return Validator.value(value).required("Issue Date is required");
            },
            "data.expired_date": function (value = null) {
                return Validator.value(value).required("Expired Date is required");
            },
            "data.depend_head_ids": function (value = null) {
                return Validator.value(value).required("At least one depend head is required");
            },
        },
    };
</script>

<style scoped>
    .checkbox-dropdown {
        border-radius: 0.375rem;
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        z-index: 1000;
    }

    .selected-depend-heads .badge {
        font-size: 0.75rem;
        padding: 0.35em 0.65em;
    }

    .checkbox-options {
        border: 1px solid #dee2e6;
        border-radius: 0.375rem;
        padding: 0.5rem;
    }
</style>
