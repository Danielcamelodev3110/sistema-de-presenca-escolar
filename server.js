const express = require('express');
const mysql = require('mysql2/promise');
const cors = require('cors');
const path = require('path');

const app = express();
app.use(cors());
app.use(express.json());
app.use(express.static(path.join(__dirname, 'public')));

// Configuração do banco de dados (InfinityFree)
const dbConfig = {
  host: 'sql207.infinityfree.com',
  user: 'if0_42703980',
  password: 'Isadan001',
  database: 'if0_42703980_escola_nfc',
  port: 3306
};

// Rota 1: Registro de presença via Web NFC
app.post('/api/presenca', async (req, res) => {
  const { nfc_uid } = req.body;

  if (!nfc_uid) {
    return res.status(400).json({ sucesso: false, mensagem: "UID NFC não recebido." });
  }

  try {
    const connection = await mysql.createConnection(dbConfig);
    
    const [alunos] = await connection.execute(
      'SELECT id, nome FROM alunos WHERE nfc_uid = ?',
      [nfc_uid]
    );

    if (alunos.length === 0) {
      await connection.end();
      return res.json({ sucesso: false, mensagem: "Tag NFC não cadastrada no sistema." });
    }

    const aluno = alunos[0];
    await connection.execute(
      'INSERT INTO frequencia (aluno_id, data_presenca) VALUES (?, NOW())',
      [aluno.id]
    );

    await connection.end();
    return res.json({
      sucesso: true,
      aluno: aluno.nome,
      mensagem: "Presença registrada com sucesso."
    });

  } catch (error) {
    return res.status(500).json({ sucesso: false, mensagem: "Erro no banco de dados: " + error.message });
  }
});

// Rota 2: Relatório de Presenças e Faltas por Período
app.get('/api/relatorio', async (req, res) => {
  const { data_inicio, data_fim } = req.query;

  if (!data_inicio || !data_fim) {
    return res.status(400).json({ sucesso: false, mensagem: "Datas de início e fim são obrigatórias." });
  }

  try {
    const connection = await mysql.createConnection(dbConfig);

    // Seleciona todos os alunos e verifica se possuem registros no período informado
    const query = `
      SELECT 
        a.id,
        a.nome,
        COUNT(f.id) AS total_presencas,
        IF(COUNT(f.id) > 0, 'Presente', 'Ausente') AS status
      FROM alunos a
      LEFT JOIN frequencia f 
        ON a.id = f.aluno_id 
        AND DATE(f.data_presenca) BETWEEN ? AND ?
      GROUP BY a.id, a.nome
      ORDER BY a.nome ASC
    `;

    const [resultados] = await connection.execute(query, [data_inicio, data_fim]);
    await connection.end();

    return res.json({ sucesso: true, dados: resultados });

  } catch (error) {
    return res.status(500).json({ sucesso: false, mensagem: "Erro ao gerar relatório: " + error.message });
  }
});

const PORT = process.env.PORT || 3000;
app.listen(PORT, () => {
  console.log(`Servidor rodando na porta ${PORT}`);
});