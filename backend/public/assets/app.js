new Vue({
    el: '#app',
    data: {
        records: [],
        search: '',
        selectedFile: null,
        loading: false,
        editing: false,
        timer: null,
        feedback: {
            type: '',
            title: '',
            message: '',
            errors: []
        },
        form: {
            id: null,
            nome: '',
            cpf: '',
            endereco: '',
            data_nascimento: '',
            valor: ''
        }
    },
    mounted: function () {
        this.loadRecords();
    },
    methods: {
        setFeedback: function (type, message, errors) {
            this.feedback = {
                type: type,
                title: type === 'success' ? 'Sucesso' : 'Atencao',
                message: message,
                errors: errors || []
            };
        },
        clearFeedback: function () {
            this.feedback = {
                type: '',
                title: '',
                message: '',
                errors: []
            };
        },
        requestJson: function (url, options) {
            return fetch(url, options || {}).then(function (response) {
                return response.json().then(function (json) {
                    if (!response.ok || !json.success) {
                        throw json;
                    }

                    return json;
                });
            });
        },
        loadRecords: function () {
            var self = this;
            self.loading = true;

            self.requestJson('/api/list.php?q=' + encodeURIComponent(self.search))
                .then(function (json) {
                    self.records = json.data || [];
                })
                .catch(function (error) {
                    self.setFeedback('error', error.message || 'Nao foi possivel carregar os registros.');
                })
                .then(function () {
                    self.loading = false;
                });
        },
        debouncedLoad: function () {
            var self = this;
            clearTimeout(self.timer);
            self.timer = setTimeout(function () {
                self.loadRecords();
            }, 300);
        },
        selectFile: function (event) {
            this.selectedFile = event.target.files.length ? event.target.files[0] : null;
        },
        importCsv: function () {
            var self = this;
            var formData = new FormData();

            if (!self.selectedFile) {
                self.setFeedback('error', 'Selecione um arquivo CSV.');
                return;
            }

            formData.append('csv', self.selectedFile);
            self.loading = true;

            fetch('/api/import.php', {
                method: 'POST',
                body: formData
            })
                .then(function (response) {
                    return response.json().then(function (json) {
                        if (!response.ok || !json.success) {
                            throw json;
                        }

                        return json;
                    });
                })
                .then(function (json) {
                    var data = json.data || {};
                    var message = json.message + ' Importados: ' + (data.imported || 0) + ', duplicados: ' + (data.duplicated || 0) + ', invalidos: ' + (data.invalid || 0) + '.';
                    self.setFeedback('success', message, data.errors || []);
                    self.selectedFile = null;
                    document.querySelector('input[type="file"]').value = '';
                    self.loadRecords();
                })
                .catch(function (error) {
                    var data = error.data || {};
                    self.setFeedback('error', error.message || 'Nao foi possivel importar o CSV.', data.errors || []);
                    self.loadRecords();
                })
                .then(function () {
                    self.loading = false;
                });
        },
        editRecord: function (record) {
            this.editing = true;
            this.form = {
                id: record.id,
                nome: record.nome,
                cpf: this.formatCpf(record.cpf),
                endereco: record.endereco,
                data_nascimento: record.data_nascimento || '',
                valor: this.formatDecimalInput(record.valor)
            };
            window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' });
        },
        updateRecord: function () {
            var self = this;
            self.loading = true;

            self.requestJson('/api/update.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(self.form)
            })
                .then(function (json) {
                    self.setFeedback('success', json.message);
                    self.cancelEdit();
                    self.loadRecords();
                })
                .catch(function (error) {
                    self.setFeedback('error', error.message || 'Nao foi possivel atualizar o registro.');
                })
                .then(function () {
                    self.loading = false;
                });
        },
        deleteRecord: function (record) {
            var self = this;

            if (!confirm('Excluir o registro de ' + record.nome + '?')) {
                return;
            }

            self.loading = true;

            self.requestJson('/api/delete.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ id: record.id })
            })
                .then(function (json) {
                    self.setFeedback('success', json.message);
                    self.loadRecords();
                })
                .catch(function (error) {
                    self.setFeedback('error', error.message || 'Nao foi possivel excluir o registro.');
                })
                .then(function () {
                    self.loading = false;
                });
        },
        cancelEdit: function () {
            this.editing = false;
            this.form = {
                id: null,
                nome: '',
                cpf: '',
                endereco: '',
                data_nascimento: '',
                valor: ''
            };
        },
        formatCpf: function (value) {
            var digits = String(value || '').replace(/\D/g, '');

            if (digits.length !== 11) {
                return value || '';
            }

            return digits.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
        },
        formatDate: function (value) {
            if (!value) {
                return '';
            }

            var parts = value.split('-');

            if (parts.length !== 3) {
                return value;
            }

            return parts[2] + '/' + parts[1] + '/' + parts[0];
        },
        formatMoney: function (value) {
            var number = Number(value || 0);

            return number.toLocaleString('pt-BR', {
                style: 'currency',
                currency: 'BRL'
            });
        },
        formatDecimalInput: function (value) {
            var number = Number(value || 0);

            return number.toLocaleString('pt-BR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }
    }
});
