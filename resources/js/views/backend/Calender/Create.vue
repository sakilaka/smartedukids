<template>
    <form v-if="!$root.spinner" @submit.prevent="submit" id="form" class="row" enctype="multipart/form-data">
        <div class="col-xl-8">
            <div class="card border">
                <div class="card-body p-3">
                    <div class="row g-3">
                        <!-- Institution Dropdown -->
                        <div class="col-12">
                            <label class="form-label">Institution <span class="text-danger">*</span></label>
                            <select v-model="data.institution_id" name="institution_id" class="form-select">
                                <option value="">Select Institution</option>
                                <option v-for="uni in $root.global.institutions" :key="uni.id" :value="uni.id">
                                    {{ uni.name }}
                                </option>
                            </select>
                            <small class="text-danger" v-if="validation.hasError('data.institution_id')">
                                {{ validation.firstError('data.institution_id') }}
                            </small>
                        </div>

                        <!-- Title Input -->
                        <div class="col-12">
                            <label class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" v-model="data.title" name="title" class="form-control"
                                placeholder="Enter title" />
                            <small class="text-danger" v-if="validation.hasError('data.title')">
                                {{ validation.firstError('data.title') }}
                            </small>
                        </div>

                        <!-- File Type Selection -->
                        <div class="col-md-4">
                            <label class="form-label">File Type <span class="text-danger">*</span></label>
                            <select v-model="data.file_type" name="file_type" class="form-select">
                                <option value="">Select Type</option>
                                <option value="Image">Image</option>
                                <option value="PDF">PDF</option>
                            </select>
                            <small class="text-danger" v-if="validation.hasError('data.file_type')">
                                {{ validation.firstError('data.file_type') }}
                            </small>
                        </div>

                        <!-- File Input -->
                        <div class="col-md-8">
                            <label class="form-label">{{ data.file_type || 'File' }} <span
                                    class="text-danger">*</span></label>
                            <input type="file" name="file" class="form-control" accept=".png,.jpg,.jpeg,.pdf"
                                @change="handleFileChange" />
                        </div>

                        <!-- File Preview Section -->
                        <div class="col-md-12 mt-2">
                            <div v-if="data.file_type === 'Image'">
                                <!-- New selected image preview -->
                                <img v-if="previewImage" :src="previewImage" alt="Preview" style="max-height: 200px;" />

                                <!-- Show existing image on edit -->
                                <img v-else-if="data.file && typeof data.file === 'string'"
                                    :src="`/storage/${data.file}`" alt="Existing File" style="max-height: 200px;" />
                            </div>

                            <div v-else-if="data.file_type === 'PDF'">
                                <!-- Show PDF file link if existing -->
                                <div v-if="data.file && typeof data.file === 'string'">
                                    <a :href="`/storage/${data.file}`" target="_blank">View PDF</a>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column -->
        <div class="col-xl-4">
            <ButtonStatus />
        </div>
    </form>
</template>

<script>
    const model = "calender";

    const addOrBack = {
        route: model + ".index",
        title: model,
        icon: "left-arrow-alt",
    };

    export default {
        data() {
            return {
                model,
                submitType: "",
                data: {
                    institution_id: "",
                    title: "",
                    file: null,
                    file_type: "Image",
                },
                previewImage: null,
            };
        },
        methods: {
            handleFileChange(e) {
                const file = e.target.files[0];
                this.data.file = file;

                // Show preview if image
                if (file && file.type.startsWith("image/")) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        this.previewImage = e.target.result;
                    };
                    reader.readAsDataURL(file);
                } else {
                    this.previewImage = null;
                }
            },
            submit() {
                this.$validate().then((res) => {
                    const error = this.validation.countErrors();
                    if (error > 0) {
                        this.notify(error, "validate");
                        return;
                    }

                    if (res) {
                        const form = document.getElementById("form");
                        const formData = new FormData(form);

                        if (this.data.file instanceof File) {
                            formData.append("file", this.data.file);
                        } else if (typeof this.data.file === "string") {
                            formData.append("existing_file", this.data.file); // send existing filename
                        }


                        if (this.data.id) {
                            this.update(this.model, formData, this.data.id, "file");
                        } else {
                            this.store(this.model, formData, this.submitType);
                        }
                    }
                });
            },

            asyncData() {
                let page = "create";
                if (this.$route.params.id) {
                    page = "edit";
                    this.get_data(this.model, this.$route.params.id, "data");
                }
                this.setBreadcrumbs(this.model, page, null, addOrBack);
            },
        },
        watch: {
            $route: {
                handler: "asyncData",
                immediate: true,
            },
        },
        validators: {
            "data.institution_id": (value = null) => {
                return Validator.value(value).required("Institution is required");
            },
            "data.title": (value = null) => {
                return Validator.value(value).required("Title is required");
            },
            "data.file_type": (value = null) => {
                return Validator.value(value).required("File Type is required");
            },

        },
    };
</script>

