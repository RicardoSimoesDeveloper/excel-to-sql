## 📦 Pré-requisitos

Antes de começar, certifique-se de ter instalado em seu ambiente:

- PHP >= 8.1  
- Composer  
- Node.js >= 18  
- NPM ou Yarn  
- Banco de dados MySQL ou PostgreSQL  
- Git  

---

## ⚡ Instalação

1. Clone o repositório:

```bash
git clone https://github.com/seu-usuario/excel-to-sql.git
cd excel-to-sql
Instale dependências do backend:
composer install
Crie o arquivo .env baseado no .env.example e configure seu banco de dados:
cp .env.example .env
php artisan key:generate

Exemplo de configuração do .env:

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=excel_to_sql
DB_USERNAME=root
DB_PASSWORD=
Execute as migrations (caso existam tabelas para logs ou histórico):
php artisan migrate
Instale dependências do frontend:
npm install
Compile os assets:
npm run dev
🚀 Executando o projeto

Inicie o servidor Laravel:

php artisan serve

Abra o navegador em:

http://127.0.0.1:8000

Você verá a interface do Excel → SQL Generator, onde poderá importar planilhas e gerar scripts SQL.

📝 Como usar
Clique em Selecionar arquivo e carregue seu arquivo Excel (.xlsx).
Configure a tabela de destino e os campos correspondentes (caso necessário).
Clique em Gerar SQL.
O script SQL será exibido e poderá ser copiado para seu banco de dados.

O sistema suporta:

Importação de múltiplas linhas do Excel.
Geração de comandos INSERT INTO automaticamente.
💡 Exemplo de uso

Arquivo Excel (produtos.xlsx):

id	nome	preco
1	Caneta	2.50
2	Lápis	1.75

Script SQL gerado:

INSERT INTO produtos (id, nome, preco) VALUES (1, 'Caneta', 2.50);
INSERT INTO produtos (id, nome, preco) VALUES (2, 'Lápis', 1.75);
⚙️ Estrutura do projeto
excel-to-sql/
├─ app/
├─ resources/
│  ├─ js/
│  │  └─ Pages/Home.vue   # Interface principal
├─ routes/
├─ database/
├─ public/
├─ composer.json
├─ package.json
└─ README.md
📚 Dependências importantes
Laravel Excel
 → leitura e manipulação de arquivos Excel
Vue.js
 → interface reativa
TailwindCSS
 → estilização rápida
🛠️ Contribuindo
Faça um fork do projeto.
Crie uma branch para sua feature (git checkout -b feature/nova-feature).
Faça commit das suas alterações (git commit -m 'Adiciona nova feature').
Faça push para sua branch (git push origin feature/nova-feature).
Abra um Pull Request.
