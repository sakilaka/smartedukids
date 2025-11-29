<template>
    <div class="col-xl-6 mx-auto">
        <div class="card">
            <div class="card-body">
                <div class="border border-success p-4 rounded">
                    <!------------ Single Input ------------>
                    <div class="row mb-3">
                        <div class="col-4">
                            <label>Search By</label>
                            <select v-model="searchField" class="form-select form-select-sm">
                                <option value="software_id">Software ID</option>
                                <option value="roll">Roll</option>
                                <option value="name">Name</option>
                                <option value="mobile">Mobile</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label>Search Value</label>
                            <input type="text" v-model="searchValue" class="form-control form-control-sm"
                                placeholder="Enter search value" @keyup.enter="searchStudent()" />
                        </div>
                        <div class="col-2 pt-4">
                            <button @click="searchStudent()" class="btn btn-sm btn-success">
                                <span v-if="$root.spinner" style="height: 1rem; width: 1rem; font-size: 11px"
                                    class="spinner-border text-white"></span>
                                <i v-else class="bx bx-search mx-0 fw-bold"></i>
                            </button>
                        </div>
                    </div>


                    <div class="row">
                        <!-- <Input title="Software ID" field="software_id" :req="true" :col="10" class="mb-3 pe-0" />
                        <div class="col-1 pt-1 ps-0">
                            <button @click="searchStudent()" class="btn btn-sm btn-success mt-3">
                                <span v-if="$root.spinner" style="height: 1rem; width: 1rem; font-size: 11px"
                                    class="spinner-border text-white"></span>

                                <i v-else class="bx bx-search mx-0 fw-bold"></i>
                            </button>
                        </div> -->

                        <div class="col-6">
                            <div class="col-12 mb-3">
                                <label> Campus </label>
                                <input type="text" v-model="student_info.campus.name"
                                    class="form-control form-control-sm" placeholder="Campus" readonly />
                            </div>
                            <div class="col-12 mb-3">
                                <label> Shift </label>
                                <input type="text" v-model="student_info.shift.name"
                                    class="form-control form-control-sm" placeholder="Shift" readonly />
                            </div>
                            <div class="col-12 mb-3">
                                <label> Medium/Version </label>
                                <input type="text" v-model="student_info.medium.name"
                                    class="form-control form-control-sm" placeholder="Medium/Version" readonly />
                            </div>
                            <div class="col-12 mb-3">
                                <label> Academic Class </label>
                                <input type="text" v-model="student_info.academic_class.name"
                                    class="form-control form-control-sm" placeholder="Academic Class" readonly />
                            </div>
                            <div class="col-12 mb-3">
                                <label> Group </label>
                                <input type="text" v-model="student_info.group.name"
                                    class="form-control form-control-sm" placeholder="Group" readonly />
                            </div>
                            <div class="col-12 mb-3">
                                <label> Section </label>
                                <input type="text" v-model="student_info.section.name"
                                    class="form-control form-control-sm" placeholder="Section" readonly />
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="col-12 mb-3">
                                <label> Student Name </label>
                                <input type="text" v-model="student_info.name_en" class="form-control form-control-sm"
                                    placeholder="Student Name" readonly />
                            </div>
                            <div class="col-12 mb-3">
                                <label> Fathers Name </label>
                                <input type="text" v-model="student_info.profile.fathers_name_en"
                                    class="form-control form-control-sm" placeholder="Fathers Name" readonly />
                            </div>
                            <div class="col-12 mb-3">
                                <label> Mothers Name </label>
                                <input type="text" v-model="student_info.profile.mothers_name_en"
                                    class="form-control form-control-sm" placeholder="Mothers Name" readonly />
                            </div>
                            <!------------ Single Input ------------>
                            <div class="col-12 mb-3">
                                <Label title="Payment Purpose" :req="true"
                                    :condition="validation.hasError('data.account_head_id')"
                                    :msg="validation.firstError('data.account_head_id')" />
                                <select v-model="data.account_head_id" class="form-select form-select-sm" :class="{
                                    'form-invalid': validation.hasError('data.account_head_id'),
                                }">
                                    <option :value="null">--Select Any--</option>
                                    <template v-for="(item, index) in fees_lists">
                                        <option :key="index" v-bind:value="item.account_head_id">
                                            {{ item.account_head_name }}
                                        </option>
                                    </template>
                                </select>
                            </div>

                            <!-- Month Selection (only for tuition fee) -->
                            <div class="col-12 mb-3" v-if="isTuitionFeeSelected">
                                <Label title="Select Months" :req="true"
                                    :condition="validation.hasError('selectedMonths')"
                                    :msg="validation.firstError('selectedMonths')" />

                                <div class="month-container"
                                    style="max-height: 200px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; border-radius: 5px;">
                                    <!-- ✅ If no months available -->
                                    <div v-if="pendingMonths.length === 0" class="text-center text-success fw-bold">
                                        All tuition fees are paid.
                                    </div>

                                    <!-- ✅ Show months if available -->
                                    <div v-else>
                                        <div v-for="month in pendingMonths" :key="month.id" class="form-check">
                                            <input class="form-check-input month-checkbox" type="checkbox"
                                                :value="month" v-model="selectedMonths" :id="'month-' + month.id">
                                            <label class="form-check-label month-label" :for="'month-' + month.id">
                                                {{ getMonthName(month.month) }}
                                            </label>
                                            <span class="text-muted">({{ month.amount }})</span>
                                        </div>
                                    </div>
                                </div>
                            </div>


                            <Input title="Fees Amount" field="fees_amount" :req="true" :col="12" class="mb-3"
                                :disable="data.fees_amount == 0 ? false : true" />
                            <Input title="Discount Amount" field="discount_amount" :req="true" :col="12" class="mb-3"
                                disable="true" />
                            <Input title="Payable Amount" field="amount" :req="true" :col="12" class="mb-3"
                                disable="true" />

                            <!-- button -->
                            <div class="row">
                                <div class="col-xl-6 text-center mt-2">
                                    <button @click="submit" type="button"
                                        :disabled="validation.countErrors() > 0 || isSubmittingSsl"
                                        class="btn btn-sm btn-success">
                                        <span v-if="isSubmittingSsl">
                                            <span class="spinner-border spinner-border-sm"></span>
                                            processing..
                                        </span>
                                        <span v-else>Pay Now</span>
                                    </button>
                                </div>

                                <div class="col-xl-6 text-center mt-2">
                                    <button @click="submitCash" type="button"
                                        :disabled="validation.countErrors() > 0 || isSubmittingCash"
                                        class="btn btn-sm btn-success">
                                        <span v-if="isSubmittingCash">
                                            <span class="spinner-border spinner-border-sm"></span>
                                            processing..
                                        </span>
                                        <span v-else>Cash Collection</span>
                                    </button>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
    // set breadcrumb
    const breadcrumb = [
        { route: "student.index", title: "Student" },
        { route: "student.index", title: "Student Payment" },
    ];

    export default {
        data() {
            return {
                customBreadcrumb: { breadcrumb: breadcrumb, addOrBack: {} },

                student_info: {
                    profile: {},
                    section: {},
                    shift: {},
                    campus: {},
                    medium: {},
                    group: {},
                    academic_class: {},
                },
                monthValidationError: null,
                discounts: [],
                fees_lists: [],
                paymentList: [],
                selectedMonths: [],
                isSubmittingSsl: false,
                isSubmittingCash: false,
                searchField: 'software_id', // Default search field
                searchValue: '',
                data: {
                    software_id: null,
                    student_id: null,
                    account_head_id: null,
                    account_head_type: null,
                    fees_amount: null,
                    discount_amount: null,
                    amount: null,
                },
            };
        },

        computed: {
            isTuitionFeeSelected() {
                if (!this.data.account_head_id) return false;
                const selected = this.fees_lists.find(item => item.account_head_id === this.data.account_head_id);
                return selected && selected.account_head_type === 'tuition';
            },
            pendingMonths() {
                return this.paymentList.filter(item => item.status === 'pending');
            },
            monthlyFee() {
                return this.pendingMonths.length > 0 ? parseFloat(this.pendingMonths[0].amount) : 0;
            }
        },

        methods: {
            submit() {
                if (this.isSubmittingSsl) return;
                this.isSubmittingSsl = true;
                this.monthValidationError = null;

                // Validate month selection if tuition fee is selected
                if (this.isTuitionFeeSelected && this.selectedMonths.length === 0) {
                    this.monthValidationError = "Please select at least one month";
                }

                this.$validate().then((res) => {
                    const error = this.validation.countErrors();

                    // If there is an error or month validation error
                    if (error > 0 || this.monthValidationError) {
                        if (this.monthValidationError) {
                            this.notify(this.monthValidationError, "error");
                        } else {
                            console.log(this.validation.allErrors());
                            this.notify("Please fix the form errors", "error");
                        }
                        this.isSubmittingSsl = false; // 🔑 reset spinner here
                        return false;
                    }

                    if (this.$root.submit) {
                        this.isSubmittingSsl = false; // 🔑 reset if blocked
                        return false;
                    }

                    // Prepare data to send
                    const paymentData = {
                        ...this.data,
                        tuitions_id: this.isTuitionFeeSelected
                            ? this.selectedMonths.map((m) => m.id)
                            : [],
                    };

                    if (res) {
                        this.$root.submit = true;
                        axios
                            .post("/studentPayment/payment", paymentData)
                            .then((res) => {
                                if (res.status == 200) {
                                    if (res.data?.data?.checkout_url) {
                                        this.notify(res.data.message, "success");
                                        window.location.href = res.data.data.checkout_url;
                                    } else {
                                        this.notify(
                                            "Sorry!! Payment cannot proceed at this time, please try again",
                                            "error"
                                        );
                                    }
                                } else {
                                    this.notify(res.data.error, "error");
                                }
                            })
                            .catch((error) => {
                                console.error(error);
                                this.notify("Something went wrong", "error");
                            })
                            .finally(() => {
                                this.$root.submit = false;
                                this.isSubmittingSsl = false; // 🔑 always reset
                            });
                    } else {
                        this.isSubmittingSsl = false; // 🔑 reset if validation failed
                    }
                });
            },


            submitCash() {
                if (this.isSubmittingCash) return;
                this.isSubmittingCash = true;

                this.monthValidationError = null;

                // Validate month selection if tuition fee is selected
                if (this.isTuitionFeeSelected && this.selectedMonths.length === 0) {
                    this.monthValidationError = "Please select at least one month";
                }

                this.$validate().then((res) => {
                    const error = this.validation.countErrors();

                    // If there is an error or month validation error
                    if (error > 0 || this.monthValidationError) {
                        if (this.monthValidationError) {
                            this.notify(this.monthValidationError, "error");
                        } else {
                            this.notify("Please fix the form errors", "error");
                        }
                        this.isSubmittingCash = false; // 🔑 reset spinner
                        return false;
                    }

                    if (this.$root.submit) {
                        this.isSubmittingCash = false; // 🔑 reset if blocked
                        return false;
                    }

                    if (!confirm("Are you sure for cash collection?")) {
                        this.isSubmittingCash = false;
                        return false;
                    }

                    // Prepare data
                    const paymentData = {
                        ...this.data,
                        tuitions_id: this.isTuitionFeeSelected
                            ? this.selectedMonths.map((m) => m.id)
                            : [],
                        payment_method: "Cash",
                    };

                    if (res) {
                        this.$root.submit = true;
                        axios
                            .post("/studentPayment/paymentCash", paymentData)
                            .then((res) => {
                                if (res.status === 200) {
                                    this.notify(
                                        res.data.message ||
                                        "Cash payment recorded successfully",
                                        "success"
                                    );
                                } else {
                                    this.notify(
                                        res.data.error || "Payment failed",
                                        "error"
                                    );
                                }
                            })
                            .catch((err) => {
                                console.error(err);
                                this.notify("Something went wrong", "error");
                            })
                            .finally(() => {
                                this.$root.submit = false;
                                this.isSubmittingCash = false; // 🔑 always reset
                            });
                    } else {
                        this.isSubmittingCash = false; // 🔑 reset if validation failed
                    }
                });
            },



            calculateAmount() {

                if (this.isTuitionFeeSelected) {
                    return;
                }

                let feesAmount = parseFloat(this.data.fees_amount) || 0;
                let discountAmount = parseFloat(this.data.discount_amount) || 0;

                let amount = feesAmount - discountAmount;
                this.data.amount = amount >= 0 ? parseFloat(amount.toFixed(2)) : 0;

            },

            calculateTuitionFee() {

                const numberOfMonths = this.selectedMonths.length;
                const monthlyFee = this.monthlyFee;
                const monthlyDiscount = parseFloat(this.data.discount_amount) || 0;

                const totalDiscount = numberOfMonths * monthlyDiscount;

                // Calculate total fee without discount
                const totalFeeWithoutDiscount = numberOfMonths * monthlyFee;

                // Apply total discount to get net payable amount
                const netPayable = totalFeeWithoutDiscount - totalDiscount;

                // Set both fees_amount and amount directly
                this.data.fees_amount = totalFeeWithoutDiscount.toFixed(2);
                this.data.amount = netPayable >= 0 ? parseFloat(netPayable.toFixed(2)) : 0;

            },

            getMonthName(monthNumber) {
                const months = [
                    "January", "February", "March", "April", "May", "June",
                    "July", "August", "September", "October", "November", "December"
                ];
                return months[parseInt(monthNumber) - 1] || '';
            },

            searchStudent() {
                if (this.$root.spinner) return false;
                if (!this.searchValue.trim()) {
                    this.notify("Please enter a search value", "error");
                    return;
                }

                this.fees_lists = [];
                this.paymentList = [];
                this.selectedMonths = [];
                this.student_info = {
                    profile: {},
                    section: {},
                    shift: {},
                    campus: {},
                    medium: {},
                    group: {},
                    academic_class: {},
                };
                this.data.student_id = null;
                this.data.account_head_id = null;
                this.data.account_head_type = null;
                this.data.fees_amount = null;
                this.data.discount_amount = null;
                this.data.amount = null;

                this.$root.spinner = true;
                axios
                    .get("studentPayment", {
                        params: {
                            search_field: this.searchField,
                            search_value: this.searchValue
                        },
                    })
                    .then((res) => {
                        if (res.status == 200) {
                            this.student_info = res.data.student_info;
                            this.fees_lists = res.data.fees_lists;
                            this.paymentList = res.data.paymentList || [];
                            this.discounts = res.data.discounts;
                            this.data.student_id = res.data.student_info.id;
                            this.data.software_id = res.data.student_info.software_id;
                        } else {
                            this.notify(res.data.error, "error");
                        }
                    })
                    .finally((res) => (this.$root.spinner = false));
            },

        },

        watch: {
            "data.account_head_id": function (id) {
                if (id) {
                    let item = this.fees_lists.find((e) => e.account_head_id == id);
                    let discount = this.discounts.find((e) => e.account_head_id == id);

                    this.data.account_head_type = item?.account_head_type ?? null;

                    // For tuition fee, we'll calculate based on selected months
                    if (item && item.account_head_type === 'tuition') {
                        this.selectedMonths = [];
                        this.data.fees_amount = 0;
                        this.data.amount = 0;
                    } else {
                        this.data.fees_amount = item?.amount ?? 0;
                        this.calculateAmount();
                    }

                    this.data.discount_amount = discount?.amount ?? 0;
                }
            },
            "data.fees_amount": function (val) {
                if (!this.isTuitionFeeSelected) {
                    this.calculateAmount();
                }
            },
            "data.discount_amount": function (val) {

                if (this.isTuitionFeeSelected) {
                    this.calculateTuitionFee();
                } else {
                    this.calculateAmount();
                }
            },
            selectedMonths: function () {

                if (this.isTuitionFeeSelected) {
                    this.calculateTuitionFee();
                }
            }
        },


        created() {
            breadcrumbs.dispatch("setBreadcrumbs", this.customBreadcrumb);
        },

        validators: {

            "data.student_id": function (value = null) {
                return Validator.value(value).required("Student is required");
            },
            "data.account_head_id": function (value = null) {
                return Validator.value(value).required("Payment Type is required");
            },
            "data.amount": function (value = null) {
                if (value == 0) {
                    return Validator.value(null).required("Amount is required").digit();
                } else if (value < 10) {
                    return Validator.value(null).required("Minimum amount is 10").digit();
                }
                return Validator.value(value).required("Amount is required").digit();
            },
            "selectedMonths": function (value = []) {
                // This will be handled manually in the submit method
                return Validator.value(value);
            },
        },
    };
</script>
