-- 1. Criação do banco de dados
-- (Execute este bloco conectado a um banco administrativo, como 'postgres', se ainda não existir)
CREATE DATABASE catalogo_industrial
    ENCODING 'UTF8'
    LC_COLLATE 'pt_BR.UTF-8'
    LC_CTYPE 'pt_BR.UTF-8'
    TEMPLATE template0;

-- No psql, conecte-se ao banco recém-criado com:
-- \c catalogo_industrial

-- 2. Criação da tabela principal de produtos / insumos industriais
CREATE TABLE IF NOT EXISTS produtos (
    id SERIAL PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    categoria VARCHAR(60) NOT NULL,
    criado_em TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- Índice para acelerar buscas e filtros por categoria
CREATE INDEX IF NOT EXISTS idx_produtos_categoria
    ON produtos (categoria);

-- 3. Carga inicial de registros para testes
INSERT INTO produtos (nome, categoria) VALUES
    ('Fresa de Topo', 'Usinagem'),
    ('Sensor Indutivo M12', 'Automação'),
    ('Pastilha de Corte', 'Usinagem'),
    ('Válvula Proporcional', 'Hidráulica');

-- 4. Consultas equivalentes às operações do Model / Exercícios
-- Listar todos os produtos
SELECT id, nome, categoria, criado_em
FROM produtos
ORDER BY id ASC;

-- Buscar produto por ID (no psql use :id; no PDO use :id ou $1)
SELECT id, nome, categoria, criado_em
FROM produtos
WHERE id = :id;

-- Filtrar produtos por categoria (ex.: 'Usinagem')
SELECT id, nome, categoria, criado_em
FROM produtos
WHERE categoria = :categoria
ORDER BY id ASC;

-- Excluir produto por ID e retornar o registro removido (recurso do PostgreSQL)
DELETE FROM produtos
WHERE id = :id
RETURNING id, nome, categoria;