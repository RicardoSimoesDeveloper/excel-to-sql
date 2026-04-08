<template>
  <div class="min-h-screen bg-gray-100 flex items-center justify-center">
    <div class="bg-white p-8 rounded-2xl shadow-xl w-full max-w-2xl">
      
      <h1 class="text-2xl font-bold mb-6">Excel → SQL Generator</h1>

      <form @submit.prevent="submit" class="space-y-4">

        <input type="file" @change="handleFile"
          class="w-full border p-2 rounded" />

        <div class="grid grid-cols-2 gap-4">
          <select v-model="form.type" class="border p-2 rounded">
            <option value="insert">INSERT</option>
            <option value="update">UPDATE</option>
            <option value="delete">DELETE</option>
          </select>

          <input v-model="form.table"
            placeholder="Tabela"
            class="border p-2 rounded" />
        </div>

        <input v-model="form.where_columns"
          placeholder="col1,col2"
          class="w-full border p-2 rounded" />

        <select v-model="form.where_type"
          class="w-full border p-2 rounded">
          <option value="=">=</option>
          <option value="in">IN</option>
        </select>

        <button
          class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 rounded-lg font-semibold">
          Gerar SQL
        </button>

      </form>

    </div>
  </div>
</template>

<script setup>
import { reactive } from 'vue'
import { router } from '@inertiajs/vue3'

const form = reactive({
  file: null,
  type: 'insert',
  table: '',
  where_columns: '',
  where_type: '='
})

function handleFile(e) {
  form.file = e.target.files[0]
}

function submit() {
  const data = new FormData()

  Object.keys(form).forEach(key => {
    data.append(key, form[key])
  })

  router.post('/generate', data, {
    forceFormData: true
  })
}
</script>