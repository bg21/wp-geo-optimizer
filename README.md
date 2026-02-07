# GEO Optimizer 🚀

**GEO Optimizer** é um plugin de elite para WordPress focado em **Generative Engine Optimization (GEO)**. Ele foi projetado para transformar sites em fontes de alta autoridade para modelos de linguagem (LLMs) como ChatGPT, Gemini, Claude, Perplexity e o Search Generative Experience (SGE) do Google.

Desenvolvido por **[Juliana Costa](https://github.com/bg21)**.

---

## 🌟 Funcionalidades Principais

### 1. Dados Estruturados de Próxima Geração (Advanced Schema)
O plugin utiliza um grafo semântico (`@graph`) em JSON-LD para conectar entidades de forma que as IAs compreendam a hierarquia de confiança:
- **Schema Organization:** Define a marca do site.
- **Schema Person (EEAT):** Conecta o autor a perfis de autoridade (LinkedIn, Wikipedia).
- **Schema Article/Product/Software/HowTo:** Tipificação dinâmica do conteúdo.
- **Wikificação (Entity Linking):** Conecta o assunto principal a IDs globais da Wikipedia/Wikidata.

### 2. Controle de Robôs de IA (AI Robots Management)
Gestão granular de quem pode acessar seu site para treinamento ou citações:
- Bloqueio/Permissão de **GPTBot, PerplexityBot, Google-Extended e CCBot**.
- Injeção automática no `robots.txt` e Meta Tags de idioma (`inLanguage`).

### 3. Blocos Gutenberg Otimizados para IA
Uma suíte de blocos projetados para máxima extração de dados:
- **GEO Summary (TL;DR):** Resumo executivo no topo do DOM para ancoragem de contexto.
- **AI-Driven FAQ:** Respostas diretas para Featured Snippets.
- **Comparison Tables:** Tabelas estruturadas para consultas comparativas de LLMs.
- **Citation & Sources:** Blocos de "Como Citar" e "Bibliografia" para blindar o E-E-A-T.

### 4. GEO Health Dashboard
Uma central de auditoria que analisa todos os posts do site e atribui um **GEO Score**, sinalizando via semáforo (Verde/Amarelo/Vermelho) o que precisa ser otimizado.

### 5. LLM-View (Preview de Extração)
Permite que o redator visualize o conteúdo exatamente como uma IA o enxerga (texto limpo + metadados), garantindo que a "tese" do artigo seja extraível.

---

## 🚀 Como Usar

1. **Configuração Inicial:** Vá ao menu `GEO Optimizer` e configure o controle de robôs e verifique a auditoria de saúde do site.
2. **Perfil do Autor:** Em `Usuários > Perfil`, preencha os dados de autoridade (LinkedIn, Especialidades) para fortalecer o E-E-A-T.
3. **No Editor:** 
   - Preencha a **Meta Box GEO** definindo a Entidade Principal e o Revisor.
   - Utilize os blocos `/geo` para estruturar os fatos e as fontes.
   - Verifique o **GEO Score** lateral para atingir 100/100.

---

## 🛠️ Detalhes Técnicos

- **Compatibilidade:** Totalmente compatível com **Polylang** para sites multilíngues.
- **Performance:** Código leve, carregamento seletivo de assets e JSON-LD otimizado para não impactar o Core Web Vitals.
- **SEO vs GEO:** Enquanto o SEO foca em cliques, o **GEO Optimizer** foca em ser a "base da resposta" da IA.

---

## 👩‍💻 Autoria

Criado e mantido por **Juliana Costa**.
- **GitHub:** [https://github.com/bg21](https://github.com/bg21)
- **Versão:** 0.1.0
- **Licença:** GPL2
