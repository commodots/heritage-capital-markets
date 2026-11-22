<script setup>
import { computed, ref, onMounted, nextTick } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import SeoHead from '@/Components/SeoHead.vue'

const props = defineProps({
  accountType: { type: String, required: true },
  accountTypes: { type: Array, default: () => [] },
  formSchema: { type: Object, required: true },
})

const page = usePage()
const stepTitles = computed(() => props.formSchema.stepTitles)
const stepCount = computed(() => stepTitles.value.length)
const fieldLabels = computed(() => props.formSchema.fieldLabels)
const personFieldLabels = computed(() => props.formSchema.personFieldLabels)
const personFields = computed(() => props.formSchema.personFields)
const legalDisclosure = computed(() => props.formSchema.legalDisclosure)
const witnessRequired = computed(() => ['individual', 'joint'].includes(props.accountType))
const step = ref(1)
const stepHeading = ref(null)
const applicationId = ref(null)
const reference = ref('')
const errorMessage = ref('')

function emptyPerson() {
  return {
    name: '', residential_address: '', lga: '', city: '', state: '', country: '',
    telephone: '', email: '', date_of_birth: '', nationality: 'Nigerian',
    state_of_origin: '', lga_of_origin: '', occupation: '', next_of_kin_name: '',
    next_of_kin_relationship: '', next_of_kin_address: '', next_of_kin_telephone: '',
    next_of_kin_email: '', signature_mandate: '',
  }
}

const form = useForm({
  surname: '', other_names: '', gender: '', date_of_birth: '', mother_maiden_name: '',
  telephone: '', email: '', occupation: '', nationality: 'Nigerian', state_of_origin: '', lga: '',
  nin: '', id_type: props.accountType === 'individual' ? '' : 'NIN', id_number: '', id_expiry: '',
  residential_address: '', contact_address: '',
  next_of_kin_name: '', next_of_kin_relationship: '', next_of_kin_telephone: '',
  next_of_kin_email: '', next_of_kin_address: '', next_of_kin_occupation: '',
  bank_name: '', bank_branch: '', bank_account_number: '', bank_account_name: '',
  account_type: 'Savings', account_opened_at: '', direct_cash_settlement: '', bvn: '', chn: '',
  company_name: '', rc_number: '', date_of_registration: '', nature_of_business: '',
  business_address: '', directors: [emptyPerson()],
  joint_account_name: '', joint_address: '', joint_contact_number: '',
  joint_applicants: [emptyPerson(), emptyPerson()],
  guardian_name: '', guardian_relationship: '', guardian_telephone: '',
  guardian_occupation: '', estate_name: '', deceased_date_of_birth: '', estate_address: '',
  administrators: [emptyPerson()],
  additional_information: '',
  declaration_accepted: false,
  declaration_acknowledgements: {
    termsConditions: false,
    antiMoneyLaundering: false,
    eIndemnity: false,
    riskDisclosure: false,
  },
  legal_signatories: [],
  indemnity_date: '',
  indemnity_witness_name: '',
  indemnity_witness_signature: '',
  indemnity_witness_date: '',
  passport_photo: null, identity_document: null, utility_bill: null, birth_certificate: null, signature: null,
  ...Object.fromEntries((props.formSchema.documentUploads || []).map((item) => [item.key, []])),
})

const fieldErrors = ref({})
const identificationTypes = computed(() => props.accountType === 'individual'
  ? props.formSchema.identificationTypes.filter((type) => type !== 'NIN')
  : props.formSchema.identificationTypes)
const nationalities = [
  'Nigerian', 'Ghanaian', 'Kenyan', 'South African', 'Ugandan', 'Tanzanian',
  'Cameroonian', 'Sierra Leonean', 'Liberian', 'Senegalese', 'British',
  'American', 'Canadian', 'Australian', 'Chinese', 'Indian', 'French',
  'German', 'Irish', 'Italian', 'Dutch', 'Spanish', 'Japanese', 'Other',
]
const nationalitySelection = computed({
  get: () => nationalities.includes(form.nationality) ? form.nationality : 'Other',
  set: (value) => {
    if (value === 'Other') {
      if (nationalities.includes(form.nationality)) form.nationality = ''
      return
    }

    form.nationality = value
  },
})
onMounted(() => {
  const savedApplication = page.props.accountApplication

  if (savedApplication?.id) {
    applicationId.value = savedApplication.id
    reference.value = savedApplication.reference
    if (savedApplication.form_data) Object.assign(form, savedApplication.form_data)
    if (savedApplication.current_step) step.value = Math.min(stepCount.value, Math.max(1, Number(savedApplication.current_step)))
  }
  if (props.accountType === 'individual' && form.nationality === 'Other') form.nationality = ''
  syncLegalSignatories()
})

function sourceLegalSignerNames() {
  switch (props.accountType) {
    case 'individual':
      return [ [form.surname, form.other_names].filter(Boolean).join(' ').trim() ]
    case 'minor':
      return [form.guardian_name || '']
    case 'corporate':
      return (form.directors || []).map((person) => person.name || '')
    case 'joint':
      return (form.joint_applicants || []).map((person) => person.name || '')
    case 'estate':
      return (form.administrators || []).map((person) => person.name || '')
    default:
      return ['']
  }
}

function syncLegalSignatories() {
  const currentSignatories = Array.isArray(form.legal_signatories) ? form.legal_signatories : []
  form.legal_signatories = sourceLegalSignerNames().map((sourceName, index) => {
    const current = currentSignatories[index] || {}

    return {
      terms_name: current.terms_name || sourceName,
      terms_signature: current.terms_signature || '',
      terms_date: current.terms_date || '',
      aml_name: current.aml_name || sourceName,
      aml_signature: current.aml_signature || '',
      aml_date: current.aml_date || '',
      indemnity_name: current.indemnity_name || sourceName,
      indemnity_signature: current.indemnity_signature || '',
    }
  })
}

function legalSignerContact(index) {
  const peopleField = {
    corporate: 'directors',
    joint: 'joint_applicants',
    estate: 'administrators',
  }[props.accountType]
  const person = peopleField ? form[peopleField]?.[index] : null

  return {
    email: person?.email || form.email || '',
    telephone: props.accountType === 'minor'
      ? form.guardian_telephone || ''
      : person?.telephone || form.telephone || form.joint_contact_number || '',
  }
}

function clearFieldError(key) {
  if (fieldErrors.value[key]) delete fieldErrors.value[key]
}

function isRequiredField(key) {
  return (props.formSchema.requiredFieldsByStep[step.value - 1] || []).includes(key)
}

function isRequiredPersonField(key) {
  return props.formSchema.requiredPersonFields.includes(key)
}

const visibleSections = computed(() => props.formSchema.fieldsByStep.flat())
const currentStepFields = computed(() => props.formSchema.fieldsByStep[step.value - 1] || [])

function addPerson(listKey) {
  if (form[listKey].length < props.formSchema.peopleMaximum) form[listKey].push(emptyPerson())
}

function removePerson(listKey, index) {
  if (form[listKey].length > 1) form[listKey].splice(index, 1)
}

function isPhoneValid(value) {
  const normalized = value.replace(/[\s()-]/g, '')
  return /^(?:0[789]\d{9}|\+234[789]\d{9}|\+[1-9]\d{7,14})$/.test(normalized)
}

function changeIdentificationType() {
  form.id_number = ''
  form.id_expiry = ''
  clearFieldError('id_type')
  clearFieldError('id_number')
  clearFieldError('id_expiry')
}

function validateCurrentStep() {
  fieldErrors.value = {}
  let valid = true
  const type = props.accountType
  const requiredKeys = props.formSchema.requiredFieldsByStep[step.value - 1] || []

  for (const key of requiredKeys) {
    const val = form[key]
    if (val === null || val === undefined || val === '' || (Array.isArray(val) && val.length === 0)) {
      fieldErrors.value[key] = `${fieldLabels.value[key] || key} is required.`
      valid = false
    }
  }

  for (const key of ['email', 'next_of_kin_email']) {
    if (form[key] && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form[key])) {
      fieldErrors.value[key] = 'Enter a valid email address.'
      valid = false
    }
  }
  for (const key of ['telephone', 'next_of_kin_telephone', 'guardian_telephone', 'joint_contact_number']) {
    if (form[key] && !isPhoneValid(form[key])) {
      fieldErrors.value[key] = 'Enter a valid telephone number, e.g. 08012345678 or +2348012345678.'
      valid = false
    }
  }
  if (form.bvn && !/^\d{11}$/.test(form.bvn)) {
    fieldErrors.value.bvn = 'BVN must be exactly 11 digits.'
    valid = false
  }
  if (form.nin && !/^\d{11}$/.test(form.nin)) {
    fieldErrors.value.nin = 'NIN must be exactly 11 digits.'
    valid = false
  }
  if (form.account_type && !['Savings', 'Current'].includes(form.account_type)) {
    fieldErrors.value.account_type = 'Select Savings or Current.'
    valid = false
  }
  if (form.rc_number && !/^(?:RC)?\d{1,8}$/i.test(form.rc_number)) {
    fieldErrors.value.rc_number = 'Enter a valid RC number (RC followed by up to 8 digits).'
    valid = false
  }
  if (form.bank_account_number && !/^\d{10}$/.test(form.bank_account_number)) {
    fieldErrors.value.bank_account_number = 'Bank account number must be 10 digits.'
    valid = false
  }
  if (['individual', 'minor'].includes(type)) {
    if (!identificationTypes.value.includes(form.id_type)) {
      fieldErrors.value.id_type = 'Select a valid means of identification.'
      valid = false
    }
    if (form.id_type === 'NIN' && form.id_number && !/^\d{11}$/.test(form.id_number)) {
      fieldErrors.value.id_number = 'NIN must be exactly 11 digits.'
      valid = false
    }
  }

  for (const listKey of ['directors', 'administrators', 'joint_applicants']) {
    if (!currentStepFields.value.includes(listKey)) continue
    for (const [index, person] of form[listKey].entries()) {
      for (const field of personFields.value) {
        const errorKey = `${listKey}.${index}.${field}`
        if (person[field] && ['email', 'next_of_kin_email'].includes(field) && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(person[field])) {
          fieldErrors.value[errorKey] = 'Enter a valid email address.'
          valid = false
        }
        if (person[field] && ['telephone', 'next_of_kin_telephone'].includes(field) && !isPhoneValid(person[field])) {
          fieldErrors.value[errorKey] = 'Enter a valid telephone number.'
          valid = false
        }
      }
      for (const field of props.formSchema.requiredPersonFields) {
        if (!person[field]?.trim()) {
          fieldErrors.value[`${listKey}.${index}.${field}`] = `${personFieldLabels.value[field]} is required.`
          valid = false
        }
      }
    }
  }

  return valid
}

function setFile(key, event) {
  form[key] = event.target.multiple ? Array.from(event.target.files || []) : (event.target.files?.[0] ?? null)
  clearFieldError(key)
}

function appendDocuments(payload) {
  const keys = [...new Set([
    'passport_photo', 'identity_document', 'utility_bill', 'birth_certificate', 'signature',
    ...(props.formSchema.documentUploads || []).map((item) => item.key),
  ])]

  for (const key of keys) {
    const files = Array.isArray(form[key]) ? form[key] : [form[key]]
    files.forEach((file, index) => {
      if (file instanceof File) {
        const documentKey = Array.isArray(form[key]) ? `${key}_${index + 1}` : key
        payload.append(`documents[${documentKey}]`, file)
      }
    })
  }
}

function saveStep(nextStep) {
  errorMessage.value = ''
  if (!validateCurrentStep()) {
    errorMessage.value = 'Please complete all required fields correctly before continuing.'
    return
  }

  const payload = new FormData()
  payload.append('step', String(step.value))
  if (applicationId.value) payload.append('application_id', String(applicationId.value))

  const safeData = {}
  for (const key of visibleSections.value) {
    safeData[key] = form[key] ?? ''
  }
  payload.append('form_data', JSON.stringify(safeData))

  appendDocuments(payload)

  router.post(`/open-account/${props.accountType}/save-step`, payload, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: async (pageProps) => {
      // Pull app info safely from flash or shared controller response
      const saved = pageProps.props.accountApplication
      if (saved?.id) {
        applicationId.value = saved.id
        reference.value = saved.reference
      }
      if (nextStep) {
        step.value = nextStep
        await nextTick()
        stepHeading.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
      }
    },
    onError: (errors) => {
      errorMessage.value = Object.values(errors)[0] || 'Please review your entries and try again.'
    }
  })
}

function submitApplication() {
  errorMessage.value = ''

  syncLegalSignatories()
  fieldErrors.value = {}
  let valid = true
  for (const key of Object.keys(form.declaration_acknowledgements)) {
    if (!form.declaration_acknowledgements[key]) {
      fieldErrors.value[`declaration_acknowledgements.${key}`] = 'This acknowledgement is required.'
      valid = false
    }
  }
  if (props.formSchema.documentUploads?.length) {
    for (const item of props.formSchema.documentUploads || []) {
      if (!Array.isArray(form[item.key]) || form[item.key].length === 0) {
        fieldErrors.value[item.key] = `${item.label} is required.`
        valid = false
      }
    }
  }

  for (const [index, signatory] of form.legal_signatories.entries()) {
    for (const field of ['terms_name', 'terms_signature', 'terms_date', 'aml_name', 'aml_signature', 'aml_date', 'indemnity_name', 'indemnity_signature']) {
      if (!String(signatory[field] || '').trim()) {
        fieldErrors.value[`legal_signatories.${index}.${field}`] = 'This field is required.'
        valid = false
      }
    }
  }
  if (!form.indemnity_date) {
    fieldErrors.value.indemnity_date = 'The E-Indemnity date is required.'
    valid = false
  }
  if (witnessRequired.value) {
    for (const key of ['indemnity_witness_name', 'indemnity_witness_signature', 'indemnity_witness_date']) {
      if (!String(form[key] || '').trim()) {
        fieldErrors.value[key] = 'A witness is required for this application.'
        valid = false
      }
    }
  }
  if (!valid) {
    errorMessage.value = 'Complete all required fields and uploads, accept the required declaration, and fill in the signature details before submitting.'
    return
  }

  if (!applicationId.value) {
    errorMessage.value = 'Application session reference not found. Please go back to Step 3 and click Save & Continue.'
    return
  }

  form.declaration_accepted = true
  const payload = new FormData()
  payload.append('application_id', String(applicationId.value))
  payload.append('declaration_accepted', form.declaration_accepted ? '1' : '0')
  payload.append('declaration_acknowledgements', JSON.stringify(form.declaration_acknowledgements))
  payload.append('legal_signatories', JSON.stringify(form.legal_signatories))
  payload.append('indemnity_date', form.indemnity_date)
  payload.append('indemnity_witness_name', form.indemnity_witness_name || '')
  payload.append('indemnity_witness_signature', form.indemnity_witness_signature || '')
  payload.append('indemnity_witness_date', form.indemnity_witness_date || '')

  appendDocuments(payload)

  router.post(`/open-account/${props.accountType}/submit`, payload, {
    forceFormData: true,
    preserveScroll: true,
    onError: (errors) => {
      errorMessage.value = Object.values(errors)[0] || 'Submission failed. Please verify required fields.'
    },
  })
}
</script>

<template>
  <PublicLayout>
    <SeoHead :title="`Open ${formSchema.accountLabel}`"
      description="Complete the Heritage Capital Markets account opening application."
      :canonical-path="`/open-account/${accountType}`" />
    <section class="bg-heritage-navy px-6 py-14 text-white md:py-20">
      <div class="container-heritage max-w-5xl">
        <p class="text-xs font-semibold uppercase tracking-[.22em] text-heritage-gold">Investor Services · Account
          Opening</p>
        <h1 class="mt-3 font-display text-4xl font-semibold md:text-5xl">{{ formSchema.accountLabel }}</h1>
        <p class="mt-4 max-w-3xl text-white/75">Complete the form in stages. You can save your progress and return to
          the remaining steps in this browser session.</p>
      </div>
    </section>
    <section class="bg-heritage-offwhite px-6 py-12 md:py-16">
      <div class="container-heritage max-w-5xl">
        <div class="mb-8 grid grid-cols-2 gap-3"
          :class="stepCount === 4 ? 'md:grid-cols-4' : 'md:grid-cols-3'">
          <div v-for="(title, i) in stepTitles" :key="title" class="border p-4"
            :class="step === i + 1 ? 'border-heritage-gold bg-white' : 'border-slate-200 bg-white/60'">
            <p class="text-xs font-bold text-heritage-gold">STEP 0{{ i + 1 }}</p>
            <p class="mt-1 text-sm font-semibold text-heritage-navy">{{ title }}</p>
          </div>
        </div>
        <form class="bg-white p-6 shadow-sm md:p-10"
          @submit.prevent="step < stepCount ? saveStep(step + 1) : submitApplication()">
          <div v-if="reference" class="mb-5 border border-green-200 bg-green-50 p-3 text-sm text-green-800">Application
            reference: <strong>{{ reference }}</strong></div>
          <div v-if="errorMessage" class="mb-5 border border-red-200 bg-red-50 p-3 text-sm text-red-700">{{ errorMessage
          }}</div>
          <h2 ref="stepHeading" class="scroll-mt-24 font-display text-2xl font-semibold text-heritage-navy">{{ stepTitles[step - 1] }}</h2>
          <p class="mt-2 text-sm text-slate-500">Complete the required fields marked with <span class="font-bold text-red-600">*</span>.</p>
          <div v-if="step < stepCount" class="mt-6 grid gap-5 md:grid-cols-2">
            <section v-if="step === 1 && formSchema.staffFields?.length"
              class="border border-slate-200 bg-slate-50 p-5 md:col-span-2">
              <h3 class="font-semibold text-heritage-navy">HCML staff use only</h3>
              <div class="mt-4 grid gap-4 md:grid-cols-2">
                <div v-for="field in formSchema.staffFields" :key="field.key">
                  <template v-if="field.type === 'yes_no'">
                    <p class="text-sm font-semibold text-slate-500">
                      {{ field.label }}
                      <span class="ml-2 text-xs font-normal">To be filled by HCML staff.</span>
                    </p>
                    <div class="mt-2 flex gap-5 text-sm text-slate-500">
                      <label class="flex items-center gap-2"><input type="checkbox" disabled> Yes</label>
                      <label class="flex items-center gap-2"><input type="checkbox" disabled> No</label>
                    </div>
                  </template>
                  <label v-else class="block">
                    <span class="text-sm font-semibold text-slate-500">
                      {{ field.label }}
                      <span class="ml-2 text-xs font-normal">To be filled by HCML staff.</span>
                    </span>
                    <input disabled class="mt-2 w-full border border-slate-200 bg-slate-100 px-3 py-3 text-slate-500">
                  </label>
                </div>
              </div>
            </section>
            <template v-for="key in currentStepFields" :key="key">
              <section v-if="['directors', 'administrators', 'joint_applicants'].includes(key)"
                class="space-y-4 md:col-span-2">
                <div class="flex flex-wrap items-center justify-between gap-3">
                  <h3 class="font-semibold text-heritage-navy">
                    {{ fieldLabels[key] }} <span v-if="isRequiredField(key)" class="text-red-600">*</span>
                  </h3>
                  <button v-if="key === 'directors' || key === 'administrators'" type="button"
                    class="border border-heritage-navy px-4 py-2 text-sm font-semibold text-heritage-navy"
                    :disabled="form[key].length >= formSchema.peopleMaximum" @click="addPerson(key)">
                    Add {{ key === 'administrators' ? 'Administrator' : 'Director' }}
                  </button>
                </div>
                <article v-for="(person, index) in form[key]" :key="index" class="rounded-lg border border-slate-200 p-4">
                  <div class="mb-4 flex items-center justify-between">
                    <h4 class="font-semibold text-heritage-navy">
                      {{ key === 'joint_applicants' ? `Party ${index + 1}` : `${key === 'administrators' ? 'Administrator' : 'Director'} ${index + 1}` }}
                    </h4>
                    <button v-if="key !== 'joint_applicants' && form[key].length > 1" type="button"
                      class="text-xs font-semibold text-red-700" @click="removePerson(key, index)">Remove</button>
                  </div>
                  <div class="grid gap-4 md:grid-cols-2">
                    <label v-for="field in personFields" :key="field" class="block">
                      <span class="text-sm font-semibold text-heritage-navy">
                        {{ personFieldLabels[field] }} <span v-if="isRequiredPersonField(field)" class="text-red-600">*</span>
                      </span>
                      <select v-if="field === 'nationality'" v-model="person[field]" :required="isRequiredPersonField(field)" class="mt-2 w-full border border-slate-300 px-3 py-3">
                        <option v-for="nationality in nationalities" :key="nationality" :value="nationality">{{ nationality }}</option>
                      </select>
                      <textarea v-else-if="field.includes('address')" v-model="person[field]" rows="2" :required="isRequiredPersonField(field)" class="mt-2 w-full border border-slate-300 px-3 py-3" />
                      <input v-else v-model="person[field]" :type="field === 'email' || field.endsWith('_email') ? 'email' : field.includes('telephone') ? 'tel' : (field.includes('date') || field === 'id_expiry') ? 'date' : 'text'"
                        :required="isRequiredPersonField(field)"
                        :placeholder="field.includes('telephone') ? '08012345678 or +2348012345678' : ''"
                        class="mt-2 w-full border px-3 py-3"
                        :class="fieldErrors[`${key}.${index}.${field}`] ? 'border-red-500' : 'border-slate-300'"
                        @input="clearFieldError(`${key}.${index}.${field}`)" />
                      <span v-if="fieldErrors[`${key}.${index}.${field}`]" class="mt-1 block text-xs text-red-600">
                        {{ fieldErrors[`${key}.${index}.${field}`] }}
                      </span>
                    </label>
                  </div>
                </article>
                <p v-if="fieldErrors[key]" class="text-xs text-red-600">{{ fieldErrors[key] }}</p>
              </section>
              <label v-else-if="fieldLabels[key] && !(accountType === 'individual' && ['id_number', 'id_expiry'].includes(key) && !form.id_type)" class="block"
                :class="['additional_information', 'residential_address', 'contact_address', 'next_of_kin_address', 'business_address', 'joint_address', 'estate_address'].includes(key) ? 'md:col-span-2' : ''">
                <span class="text-sm font-semibold text-heritage-navy">
                  {{ key === 'id_type' && accountType === 'individual' ? 'Other Means of Identification' : (key === 'id_number' && accountType === 'individual' ? 'ID Number' : fieldLabels[key]) }}
                  <span v-if="isRequiredField(key)" class="text-red-600">*</span>
                </span>
                <template v-if="key === 'nationality' && accountType === 'individual'">
                  <select v-model="nationalitySelection" :required="isRequiredField(key) && nationalitySelection !== 'Other'"
                    class="mt-2 w-full border border-slate-300 px-3 py-3" @change="clearFieldError(key)">
                    <option v-for="nationality in nationalities" :key="nationality" :value="nationality">{{ nationality }}</option>
                  </select>
                  <input v-if="nationalitySelection === 'Other'" v-model="form.nationality" type="text"
                    :required="isRequiredField(key)" autocomplete="country-name" placeholder="Enter your nationality"
                    class="mt-2 w-full border border-slate-300 px-3 py-3"
                    :class="fieldErrors[key] ? 'border-red-500' : ''" @input="clearFieldError(key)">
                </template>
                <select v-else-if="key === 'nationality'" v-model="form[key]" required
                  class="mt-2 w-full border border-slate-300 px-3 py-3" @change="clearFieldError(key)">
                  <option v-for="nationality in nationalities" :key="nationality" :value="nationality">{{ nationality }}</option>
                </select>
                <select v-else-if="key === 'gender'" v-model="form[key]" class="mt-2 w-full border border-slate-300 px-3 py-3" @change="clearFieldError(key)">
                  <option value="">Select gender</option><option>Female</option><option>Male</option><option>Prefer not to say</option>
                </select>
                <select v-else-if="key === 'id_type'" v-model="form[key]" :required="isRequiredField(key)" class="mt-2 w-full border border-slate-300 px-3 py-3" @change="changeIdentificationType">
                  <option value="" disabled>Select a means of identification</option>
                  <option v-for="identificationType in identificationTypes" :key="identificationType" :value="identificationType">{{ identificationType }}</option>
                </select>
                <select v-else-if="key === 'direct_cash_settlement'" v-model="form[key]" :required="isRequiredField(key)" class="mt-2 w-full border border-slate-300 px-3 py-3" @change="clearFieldError(key)">
                  <option value="">Select an option</option><option value="yes">Yes</option><option value="no">No</option>
                </select>
                <select v-else-if="key === 'account_type'" v-model="form[key]" :required="isRequiredField(key)" class="mt-2 w-full border border-slate-300 px-3 py-3" @change="clearFieldError(key)">
                  <option value="Savings">Savings</option><option value="Current">Current</option>
                </select>
                <textarea v-else-if="key.includes('address') || key === 'additional_information'" v-model="form[key]" rows="3" :required="isRequiredField(key)"
                  class="mt-2 w-full border border-slate-300 px-3 py-3" @input="clearFieldError(key)" />
                <input v-else v-model="form[key]" :type="['date_of_birth','deceased_date_of_birth','id_expiry','date_of_registration','account_opened_at'].includes(key) ? 'date' : (key.includes('email') ? 'email' : (key.includes('telephone') || key === 'joint_contact_number' ? 'tel' : 'text'))"
                  :required="isRequiredField(key)"
                  :inputmode="['bvn', 'nin'].includes(key) || (key === 'id_number' && form.id_type === 'NIN') ? 'numeric' : (['id_number', 'bank_account_number'].includes(key) ? undefined : (key.includes('telephone') || key === 'joint_contact_number' ? 'tel' : undefined))"
                  :maxlength="['bvn', 'nin'].includes(key) || (key === 'id_number' && form.id_type === 'NIN') ? 11 : (key === 'bank_account_number' ? 10 : (key === 'rc_number' ? 10 : undefined))"
                  :pattern="['bvn', 'nin'].includes(key) || (key === 'id_number' && form.id_type === 'NIN') ? '[0-9]{11}' : (key === 'bank_account_number' ? '[0-9]{10}' : (key === 'rc_number' ? '(RC)?[0-9]{1,8}' : undefined))"
                  :placeholder="key === 'bvn' ? 'Enter 11-digit BVN' : (key === 'nin' ? 'Enter 11-digit NIN' : (key === 'id_number' ? (form.id_type === 'NIN' ? 'Enter 11-digit NIN' : 'Enter identification number') : (key === 'bank_account_number' ? 'Enter 10-digit account number' : (key === 'rc_number' ? 'e.g. RC123456' : (key.includes('telephone') || key === 'joint_contact_number' ? '08012345678 or +2348012345678' : '')))))"
                  class="mt-2 w-full border px-3 py-3"
                  :class="fieldErrors[key] ? 'border-red-500' : 'border-slate-300'"
                  @input="clearFieldError(key)" />
                <span v-if="fieldErrors[key]" class="mt-1 block text-xs text-red-600">{{ fieldErrors[key] }}</span>
              </label>
            </template>
          </div>
          <div v-else class="mt-6 space-y-5">
            <section class="space-y-5">
              <p class="text-sm text-slate-600">Read each disclosure. The signature and date fields below are part of the account-opening declaration.</p>
              <article v-for="(section, sectionKey) in legalDisclosure" :key="sectionKey" class="border border-slate-200 p-5">
                <h3 class="font-display text-xl font-semibold text-heritage-navy">{{ section.title }}</h3>
                <ol v-if="section.clauses" class="mt-4 list-[lower-alpha] space-y-3 pl-5 text-sm leading-6 text-slate-700">
                  <li v-for="(clause, clauseKey) in section.clauses" :key="clauseKey">{{ clause }}</li>
                </ol>
                <div v-if="section.paragraphs" class="mt-4 space-y-3 text-sm leading-6 text-slate-700">
                  <p v-for="paragraph in section.paragraphs" :key="paragraph">{{ paragraph }}</p>
                </div>
                <div v-if="sectionKey === 'eIndemnity'" class="mt-4 space-y-2 border-t border-slate-200 pt-4 text-sm text-slate-700">
                  <p v-for="(signatory, index) in form.legal_signatories" :key="index">
                    Whereas: {{ signatory.indemnity_name }} · Email: {{ legalSignerContact(index).email }} · Telephone: {{ legalSignerContact(index).telephone }}
                  </p>
                </div>
                <label v-if="section.acknowledgement" class="mt-4 flex gap-3 border-t border-slate-200 pt-4 text-sm font-medium leading-6 text-slate-800">
                  <input v-model="form.declaration_acknowledgements[sectionKey]" type="checkbox" required class="mt-1"
                    @change="clearFieldError(`declaration_acknowledgements.${sectionKey}`)">
                  <span>{{ section.acknowledgement }} <span class="font-bold text-red-600">*</span>
                    <span v-if="fieldErrors[`declaration_acknowledgements.${sectionKey}`]" class="mt-1 block text-xs text-red-600">
                      {{ fieldErrors[`declaration_acknowledgements.${sectionKey}`] }}
                    </span>
                  </span>
                </label>
              </article>
            </section>

            <section class="space-y-4 border border-slate-200 p-5">
              <h3 class="font-display text-xl font-semibold text-heritage-navy">Signatures</h3>
              <article v-for="(signatory, index) in form.legal_signatories" :key="index" class="border-t border-slate-200 pt-4">
                <h4 class="font-semibold text-heritage-navy">{{ formSchema.legalSignatoryLabel }} {{ index + 1 }}</h4>
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                  <label v-for="field in [
                    { key: 'terms_name', label: 'Name for Terms and Conditions' },
                    { key: 'terms_signature', label: 'Terms and Conditions Signature (type full name)' },
                    { key: 'terms_date', label: 'Terms and Conditions Date' },
                    { key: 'aml_name', label: 'Name for Anti-Money Laundering Declaration' },
                    { key: 'aml_signature', label: 'Anti-Money Laundering Signature (type full name)' },
                    { key: 'aml_date', label: 'Anti-Money Laundering Date' },
                    { key: 'indemnity_name', label: 'Name for E-Indemnity' },
                    { key: 'indemnity_signature', label: 'E-Indemnity Signature (type full name)' },
                  ]" :key="field.key" class="block">
                    <span class="text-sm font-semibold text-heritage-navy">{{ field.label }} <span class="text-red-600">*</span></span>
                    <input v-model="signatory[field.key]" :type="field.key.endsWith('_date') ? 'date' : 'text'" required
                      class="mt-2 w-full border px-3 py-3"
                      :class="fieldErrors[`legal_signatories.${index}.${field.key}`] ? 'border-red-500' : 'border-slate-300'"
                      @input="clearFieldError(`legal_signatories.${index}.${field.key}`)" />
                    <span v-if="fieldErrors[`legal_signatories.${index}.${field.key}`]" class="mt-1 block text-xs text-red-600">
                      {{ fieldErrors[`legal_signatories.${index}.${field.key}`] }}
                    </span>
                  </label>
                </div>
              </article>
              <label class="block max-w-sm">
                <span class="text-sm font-semibold text-heritage-navy">E-Indemnity Date <span class="text-red-600">*</span></span>
                <input v-model="form.indemnity_date" type="date" required class="mt-2 w-full border border-slate-300 px-3 py-3"
                  :class="fieldErrors.indemnity_date ? 'border-red-500' : ''" @input="clearFieldError('indemnity_date')" />
                <span v-if="fieldErrors.indemnity_date" class="mt-1 block text-xs text-red-600">{{ fieldErrors.indemnity_date }}</span>
              </label>
              <div class="border-t border-slate-200 pt-4">
                <h4 class="font-semibold text-heritage-navy">
                  Witness <span v-if="witnessRequired" class="text-red-600">*</span>
                  <span v-else class="text-slate-500">(optional)</span>
                </h4>
                <div class="mt-3 grid gap-4 md:grid-cols-3">
                  <label v-for="field in [
                    { key: 'indemnity_witness_name', label: 'Witness Name', type: 'text' },
                    { key: 'indemnity_witness_signature', label: 'Witness Signature (type full name)', type: 'text' },
                    { key: 'indemnity_witness_date', label: 'Witness Date', type: 'date' },
                  ]" :key="field.key" class="block">
                    <span class="text-sm font-semibold text-heritage-navy">
                      {{ field.label }} <span v-if="witnessRequired" class="text-red-600">*</span>
                    </span>
                    <input v-model="form[field.key]" :type="field.type" :required="witnessRequired"
                      class="mt-2 w-full border border-slate-300 px-3 py-3"
                      :class="fieldErrors[field.key] ? 'border-red-500' : ''"
                      @input="clearFieldError(field.key)" />
                    <span v-if="fieldErrors[field.key]" class="mt-1 block text-xs text-red-600">{{ fieldErrors[field.key] }}</span>
                  </label>
                </div>
              </div>
            </section>

            <section v-if="accountType === 'joint'" class="space-y-4 border border-slate-200 bg-slate-50 p-5">
              <h3 class="font-display text-xl font-semibold text-heritage-navy">For HCML use only</h3>
              <p class="text-sm leading-6 text-slate-600">Account Officer confirmation and Internal Control details are completed by Heritage Capital Markets.</p>
              <label class="block">
                <span class="text-sm font-semibold text-slate-500">Account Officer confirmation</span>
                <textarea disabled rows="3" class="mt-2 w-full border border-slate-200 bg-slate-100 px-3 py-3 text-sm text-slate-500">I confirm that all documents submitted by the client for the purpose of opening both CSCS and HCML In-House accounts have been duly sighted and confirmed by me.</textarea>
              </label>
              <div class="grid gap-4 md:grid-cols-3">
                <label v-for="field in ['Name', 'Signature', 'Date', 'Internal Control']" :key="field" class="block">
                  <span class="text-sm font-semibold text-slate-500">{{ field }}</span>
                  <input disabled :type="field === 'Date' ? 'date' : 'text'"
                    class="mt-2 w-full border border-slate-200 bg-slate-100 px-3 py-3 text-slate-500">
                </label>
              </div>
            </section>

            <section v-if="formSchema.documentUploads?.length" class="border border-amber-200 bg-amber-50 p-5 text-sm leading-6 text-slate-700">
              <h3 class="font-semibold text-heritage-navy">{{ formSchema.accountLabel }} document requirements</h3>
              <p class="mt-2">Upload all documents listed below. If a requirement includes several pages or files, combine them into one PDF or select multiple files.</p>
              <ol class="mt-2 list-decimal space-y-1 pl-5">
                <li v-for="item in formSchema.documentUploads" :key="item.key">{{ item.label }}</li>
              </ol>
            </section>

            <section v-else-if="accountType === 'individual'" class="border border-amber-200 bg-amber-50 p-5 text-sm leading-6 text-slate-700">
              <h3 class="font-semibold text-heritage-navy">Please note:</h3>
              <ul class="mt-2 list-disc space-y-2 pl-5">
                <li>Kindly attach two recent passport photographs, a copy of identification card (National ID, Drivers' License, Int'l Passport or Voters Card), and a current copy of utility bill.</li>
                <li>Clients can either choose to be settled directly by CSCS or paid by Heritage Capital Markets Limited after a transaction is consummated. Clients who choose to be settled directly should indicate by filling a direct settlement mandate form and submit it to us for processing.</li>
              </ul>
            </section>
            <p v-if="accountType === 'minor'" class="border border-slate-200 bg-slate-50 p-4 text-sm leading-6 text-slate-700">
              Clients can either choose to be settled directly by CSCS or paid by Heritage Capital Markets Limited after a transaction is consummated. Clients who choose to be settled directly should indicate by filling a direct settlement mandate form and submit it to us for processing.
            </p>

            <p class="text-sm text-slate-600">
              {{ formSchema.documentUploads?.length ? 'All listed documents are required.' : 'Upload applicable supporting documents.' }}
              Files are limited to PDF, JPG and PNG, maximum 5 MB each.
            </p>
            <label
              v-for="item in (formSchema.documentUploads?.length ? formSchema.documentUploads : [{ key: 'passport_photo', label: 'Passport Photograph' }, { key: 'identity_document', label: 'Means of Identification' }, { key: 'utility_bill', label: 'Recent Utility Bill' }, { key: 'birth_certificate', label: 'Birth Certificate' }, { key: 'signature', label: 'Signature' }])"
              :key="item.key" class="block"><span class="text-sm font-semibold text-heritage-navy">{{ item.label
              }}<span v-if="formSchema.documentUploads?.length" class="text-red-600"> *</span></span><input type="file" :multiple="!!formSchema.documentUploads?.length" :required="!!formSchema.documentUploads?.length" accept=".pdf,.jpg,.jpeg,.png" class="mt-2 block w-full border p-3 text-sm"
                :class="fieldErrors[item.key] ? 'border-red-500' : 'border-slate-300'"
                @change="setFile(item.key, $event)" /><span v-if="fieldErrors[item.key]"
                class="mt-1 block text-xs text-red-600">{{ fieldErrors[item.key] }}</span></label>
          </div>
          <div class="mt-8 flex flex-wrap justify-between gap-3 border-t border-slate-200 pt-6">
            <button v-if="step > 1" type="button" class="border border-slate-300 px-5 py-3 text-sm font-semibold"
              @click="step--">Back</button>
            <a v-else href="/open-account"
              class="border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700">Change
              account type</a>
            <button type="submit" :disabled="form.processing" class="btn-gold disabled:opacity-60">{{ form.processing ?
              'Saving…'
              : (step < stepCount ? 'Save & Continue' : 'Submit Application') }}</button>
          </div>
        </form>
      </div>
    </section>
  </PublicLayout>
</template>
