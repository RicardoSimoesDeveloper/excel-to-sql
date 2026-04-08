<template>
  <div class="p-6 max-w-6xl mx-auto space-y-6">
    <h1 class="text-3xl font-bold mb-6">Excel/CSV → SQL Avançado</h1>

    <!-- 1️⃣ Upload -->
    <div>
      <label class="block font-medium mb-1">Arquivo Excel ou CSV</label>
      <input type="file" @change="handleFile" accept=".xlsx,.xls,.csv" class="border rounded px-3 py-2 w-full"/>
    </div>

    <!-- 2️⃣ Nome da tabela -->
    <div>
      <label class="block font-medium mb-1">Nome da tabela</label>
      <input type="text" v-model="table" placeholder="Digite o nome da tabela" class="border rounded px-3 py-2 w-full"/>
    </div>

    <!-- 3️⃣ Aba (Excel) -->
    <div v-if="sheets.length > 0">
      <label class="block font-medium mb-1">Selecione a aba (Excel)</label>
      <select v-model="sheetIndex" @change="loadPreview" class="border rounded px-3 py-2 w-full">
        <option v-for="(name, idx) in sheets" :key="idx" :value="idx">{{ name }}</option>
      </select>
    </div>

    <!-- 4️⃣ Tipo de SQL -->
    <div>
      <label class="block font-medium mb-1">Tipo de script SQL</label>
      <select v-model="scriptType" class="border rounded px-3 py-2 w-full">
        <option value="INSERT">INSERT</option>
        <option value="UPDATE">UPDATE</option>
        <option value="DELETE">DELETE</option>
      </select>
    </div>

    <!-- 5️⃣ Condições WHERE -->
    <div v-if="scriptType !== 'INSERT'">
      <h2 class="font-medium mt-2 mb-1">Condições WHERE</h2>
      <div v-for="(cond, idx) in whereConditions" :key="idx" class="flex space-x-2 mb-2">
        <select v-model="cond.column" class="border rounded px-2 py-1">
          <option v-for="col in columns" :key="col" :value="col">{{ col }}</option>
        </select>
        <select v-model="cond.operator" class="border rounded px-2 py-1">
          <option>=</option>
          <option>!=</option>
          <option>&lt;</option>
          <option>&lt;=</option>
          <option>&gt;</option>
          <option>&gt;=</option>
          <option>IN</option>
          <option>NOT IN</option>
          <option>LIKE</option>
          <option>NOT LIKE</option>
          <option>IS NULL</option>
          <option>IS NOT NULL</option>
        </select>
        <input v-if="!['IS NULL','IS NOT NULL'].includes(cond.operator)" v-model="cond.value" placeholder="Valor" class="border rounded px-2 py-1 flex-1"/>
        <button type="button" @click="removeCondition(idx)" class="bg-red-500 text-white px-2 rounded">X</button>
      </div>
      <button type="button" @click="addCondition" class="bg-blue-500 text-white px-3 py-1 rounded">Adicionar condição</button>
    </div>

    <!-- 6️⃣ Tabela preview -->
    <div v-if="columns.length > 0 && previewData.length > 0">
      <h2 class="font-medium mt-2 mb-1">Pré-visualização do arquivo</h2>
      <div class="overflow-auto max-h-96 border rounded">
        <table class="min-w-full border-collapse">
          <thead class="bg-gray-200 sticky top-0">
            <tr>
              <th class="p-2 border"><input type="checkbox" v-model="selectAll" @change="toggleAllRows"/> Todos</th>
              <th v-for="col in columns" :key="col" class="p-2 border">{{ col }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, idx) in previewData" :key="idx" :class="{'bg-gray-50': idx % 2 === 0}">
              <td class="p-2 border text-center">
                <input type="checkbox" v-model="row.selected"/>
              </td>
              <td v-for="col in columns" :key="col" class="p-2 border">{{ row[col] }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- 7️⃣ Colunas incluídas -->
    <div v-if="columns.length > 0">
      <h2 class="font-medium mt-2 mb-1">Colunas para o script</h2>
      <div class="flex flex-wrap gap-2">
        <label v-for="col in columns" :key="col" class="inline-flex items-center space-x-1">
          <input type="checkbox" v-model="selectedColumns" :value="col"/>
          <span>{{ col }}</span>
        </label>
      </div>
    </div>

    <!-- 8️⃣ Gerar SQL -->
    <div class="mt-4">
      <button @click="generateSQL" class="bg-green-500 text-white px-4 py-2 rounded hover:bg-green-600">Gerar SQL</button>
    </div>

    <!-- 9️⃣ Mensagem de erro -->
    <div v-if="error" class="text-red-600 mt-2">{{ error }}</div>

    <!-- 10️⃣ Preview SQL -->
    <div v-if="sql" class="mt-6">
      <h2 class="font-bold mb-2">SQL gerado:</h2>
      <pre class="bg-gray-100 p-4 rounded max-h-96 overflow-auto">{{ sql }}</pre>
      <button @click="downloadSQL" class="mt-2 bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">Baixar SQL</button>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import axios from 'axios'

const file = ref(null)
const table = ref('')
const sheetIndex = ref(0)
const sheets = ref([])
const columns = ref([])
const selectedColumns = ref([])
const previewData = ref([])
const scriptType = ref('INSERT')
const whereConditions = ref([])
const sql = ref('')
const error = ref('')
const downloadURL = ref(null)
const selectAll = ref(true)

// Upload do arquivo e pré-visualização
const handleFile = async (event) => {
  file.value = event.target.files[0]
  if (!file.value) return

  const formData = new FormData()
  formData.append('file', file.value)
  formData.append('preview', 'true')

  try {
    const response = await axios.post('/import-excel', formData)
    sheets.value = response.data.sheets || ['Aba 0']
    columns.value = response.data.columns || []
    previewData.value = response.data.rows.map(row => {
      let obj = {}
      columns.value.forEach((col, i) => obj[col] = row[i] ?? '')
      obj.selected = true
      return obj
    })
    selectedColumns.value = [...columns.value]
    selectAll.value = true
  } catch (err) {
    error.value = err.response?.data?.error || 'Erro ao ler arquivo'
  }
}

// Toggle todas linhas
const toggleAllRows = () => {
  previewData.value.forEach(r => r.selected = selectAll.value)
}

// Condições WHERE
const addCondition = () => {
  if (columns.value.length === 0) return
  whereConditions.value.push({ column: columns.value[0], operator: '=', value: '' })
}
const removeCondition = (idx) => whereConditions.value.splice(idx,1)

// Gerar SQL
const generateSQL = async () => {
  if (!file.value || !table.value) {
    error.value = 'Arquivo e nome da tabela obrigatórios'
    return
  }
  error.value = ''
  sql.value = ''

  const rowsToExport = previewData.value.filter(r => r.selected)
  if (rowsToExport.length === 0) {
    error.value = 'Selecione pelo menos uma linha'
    return
  }

  const formData = new FormData()
  formData.append('file', file.value)
  formData.append('table', table.value)
  formData.append('sheet', sheetIndex.value)
  formData.append('scriptType', scriptType.value)
  formData.append('columns', JSON.stringify(selectedColumns.value))
  formData.append('where', JSON.stringify(whereConditions.value))
  formData.append('rows', JSON.stringify(rowsToExport.map(r => selectedColumns.value.map(c => r[c]))))

  try {
    const response = await axios.post('/import-excel', formData, { responseType: 'blob' })
    const blob = new Blob([response.data], { type: 'application/sql' })
    downloadURL.value = window.URL.createObjectURL(blob)
    sql.value = 'Arquivo pronto para download'
  } catch (err) {
    error.value = err.response?.data?.error || 'Erro ao gerar SQL'
  }
}

// Download SQL
const downloadSQL = () => {
  if (!downloadURL.value) return
  const a = document.createElement('a')
  a.href = downloadURL.value
  a.download = 'export.sql'
  document.body.appendChild(a)
  a.click()
  document.body.removeChild(a)
  window.URL.revokeObjectURL(downloadURL.value)
}
</script>

<style scoped>
pre { white-space: pre-wrap; word-wrap: break-word; }
</style>