<template>
  <section class="stack">
    <h2 class="page-title">My Profile</h2>
    <AppCard title="Profile Photo">
      <div class="photo-section">
        <img :src="photoPreview" alt="Student profile" class="profile-photo" />
        <div class="photo-actions">
          <label class="upload-btn">
            Upload Photo
            <input type="file" accept="image/*" @change="handlePhotoUpload" />
          </label>
          <button v-if="hasUploadedPhoto" class="remove-btn" @click="removePhoto">Remove Photo</button>
          <p class="hint-text">Accepted formats: JPG, PNG, WEBP. Max size: 2MB.</p>
          <p v-if="uploadError" class="error-text">{{ uploadError }}</p>
        </div>
      </div>
    </AppCard>
    <AppCard title="Student Information">
      <AppTable :columns="columns" :rows="rows" />
    </AppCard>
  </section>
</template>

<script>
import AppCard from '../../components/common/AppCard.vue';
import AppTable from '../../components/common/AppTable.vue';
import { studentService } from '../../services/studentService';

export default {
  name: 'StudentProfileView',
  components: { AppCard, AppTable },
  data() {
    return {
      profile: {},
      photoPreview: '',
      defaultPhoto:
        "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='200' height='200'%3E%3Crect width='100%25' height='100%25' fill='%23E8F1FF'/%3E%3Ccircle cx='100' cy='78' r='34' fill='%230A4DA8' opacity='0.85'/%3E%3Crect x='48' y='124' width='104' height='56' rx='28' fill='%230A4DA8' opacity='0.85'/%3E%3C/svg%3E",
      uploadError: ''
    };
  },
  computed: {
    hasUploadedPhoto() {
      return this.photoPreview && this.photoPreview !== this.defaultPhoto;
    },
    rows() {
      return Object.keys(this.profile).map((key) => ({ field: key, value: this.profile[key] }));
    },
    columns() {
      return [{ key: 'field', label: 'Field' }, { key: 'value', label: 'Value' }];
    }
  },
  async mounted() {
    this.profile = await studentService.getProfile();
    const savedPhoto = localStorage.getItem('scrs_student_profile_photo');
    this.photoPreview = savedPhoto || this.defaultPhoto;
  },
  methods: {
    handlePhotoUpload(event) {
      this.uploadError = '';
      const file = event.target.files && event.target.files[0];
      if (!file) return;

      const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
      if (!validTypes.includes(file.type)) {
        this.uploadError = 'Please upload a valid JPG, PNG, or WEBP image.';
        event.target.value = '';
        return;
      }

      if (file.size > 2 * 1024 * 1024) {
        this.uploadError = 'Image size must be 2MB or less.';
        event.target.value = '';
        return;
      }

      const reader = new FileReader();
      reader.onload = () => {
        this.photoPreview = reader.result;
        localStorage.setItem('scrs_student_profile_photo', reader.result);
      };
      reader.readAsDataURL(file);
      event.target.value = '';
    },
    removePhoto() {
      localStorage.removeItem('scrs_student_profile_photo');
      this.photoPreview = this.defaultPhoto;
      this.uploadError = '';
    }
  }
};
</script>

<style scoped>
.photo-section {
  display: flex;
  gap: 16px;
  align-items: center;
  flex-wrap: wrap;
}

.profile-photo {
  width: 120px;
  height: 120px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid #cfe0f7;
  background: #eef4ff;
}

.photo-actions {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.upload-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: fit-content;
  background: var(--primary);
  color: #fff;
  border-radius: 8px;
  padding: 8px 12px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.upload-btn input {
  display: none;
}

.remove-btn {
  width: fit-content;
  border: 1px solid #d8e4f7;
  background: #f6f9ff;
  color: #355a87;
  border-radius: 8px;
  padding: 7px 12px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.hint-text {
  margin: 0;
  font-size: 12px;
  color: var(--muted);
}

.error-text {
  margin: 0;
  font-size: 12px;
  color: var(--danger);
}
</style>
