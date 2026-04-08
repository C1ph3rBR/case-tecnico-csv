<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Importador CSV</title>
    <link rel="stylesheet" href="/assets/app.css?v=3">
</head>
<body>
    <main id="app" class="page" v-cloak>
        <section class="panel">
            <div>
                <p class="eyebrow">Teste</p>
                <h1>Importador de registros CSV</h1>
                <p class="intro">Importa arquivos separados por ponto e virgula e permite atualizações.</p>
            </div>

            <div v-if="feedback.message" class="alert" :class="feedback.type">
                <button type="button" class="alert-close" @click="clearFeedback" aria-label="Fechar mensagem">x</button>
                <strong>{{ feedback.title }}</strong>
                <span>{{ feedback.message }}</span>
                <ul v-if="feedback.errors && feedback.errors.length">
                    <li v-for="error in feedback.errors">{{ error }}</li>
                </ul>
            </div>

            <form class="upload" @submit.prevent="importCsv">
                <label>
                    Arquivo CSV
                    <input type="file" accept=".csv,text/csv" @change="selectFile">
                </label>
                <button type="submit" :disabled="loading || !selectedFile">Importar CSV</button>
            </form>

            <div class="hint">
                Colunas esperadas: nome;cpf;endereco;data_nascimento;valor;
            </div>
        </section>

        <section class="panel">
            <div class="toolbar">
                <label>
                    Buscar por nome, CPF ou endereço
                    <input type="search" v-model="search" @input="debouncedLoad" placeholder="Digite para filtrar">
                </label>
                <button type="button" @click="loadRecords" :disabled="loading">Atualizar</button>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>CPF</th>
                            <th>Endereço</th>
                            <th>Nascimento</th>
                            <th>Valor</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="record in records" :key="record.id">
                            <td>{{ record.nome }}</td>
                            <td>{{ formatCpf(record.cpf) }}</td>
                            <td>{{ record.endereco }}</td>
                            <td>{{ formatDate(record.data_nascimento) }}</td>
                            <td>{{ formatMoney(record.valor) }}</td>
                            <td class="actions">
                                <button type="button" @click="editRecord(record)">Editar</button>
                                <button type="button" class="danger" @click="deleteRecord(record)">Excluir</button>
                            </td>
                        </tr>
                        <tr v-if="!records.length">
                            <td colspan="6" class="empty">Nenhum registro encontrado.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel" v-if="editing">
            <h2>Editar registro</h2>
            <form class="grid" @submit.prevent="updateRecord">
                <label>
                    Nome
                    <input type="text" v-model="form.nome" required>
                </label>
                <label>
                    CPF
                    <input type="text" v-model="form.cpf" required>
                </label>
                <label class="wide">
                    Endereco
                    <input type="text" v-model="form.endereco" required>
                </label>
                <label>
                    Data de nascimento
                    <input type="date" v-model="form.data_nascimento">
                </label>
                <label>
                    Valor
                    <input type="text" v-model="form.valor" required>
                </label>
                <div class="form-actions wide">
                    <button type="submit" :disabled="loading">Salvar alteracoes</button>
                    <button type="button" class="secondary" @click="cancelEdit">Cancelar</button>
                </div>
            </form>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/vue@2.7.16/dist/vue.min.js"></script>
    <script src="/assets/app.js?v=3"></script>
</body>
</html>
