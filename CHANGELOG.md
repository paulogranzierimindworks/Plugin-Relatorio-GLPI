# Changelog

Todas as mudanças relevantes deste plugin são documentadas neste arquivo.

O formato segue o [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/) e o versionamento segue o [SemVer](https://semver.org/lang/pt-BR/).

Branch: `main` (GLPI 11.x, versão atual do plugin: 3.3.0)

## [3.3.0] - 2026-12-15

### Adicionado
- **Relatório por Cliente > Horas por categoria** (tela, CSV, PDF e anexo comercial dos e-mails): nova coluna **Chamados** com a quantidade de chamados do cliente em cada categoria, e o total no rodapé do PDF.

### Migração
- Versão elevada para **3.3.0**. Nenhuma tabela ou coluna mudou; basta atualizar o plugin em **Configurar > Plugins**.

## [3.2.0] - 2026-12-15

### Adicionado
- **Dashboard de Chamados > filtro Grupo**: novo filtro de múltipla escolha que mostra os chamados atribuídos a qualquer um dos grupos selecionados. A lista oferece só os grupos da entidade selecionada (dela, das subentidades e os recursivos das entidades-pai) e é recarregada ao trocar a entidade (endpoint `ajax/dashboard_groups.php`). O filtro vale também para o CSV e o PDF.
- **Dashboard de Chamados > Horas Categorias**: nova coluna **Chamados** com a quantidade de chamados com horas apontadas no período em cada categoria, e o total no rodapé. Vale para a tela, o CSV e o PDF.

### Corrigido
- **Dashboard de Chamados > filtro Categoria**: passa a listar só as categorias da entidade selecionada (dela, das subentidades e as recursivas das entidades-pai), em vez das categorias de todas as entidades. A lista é recarregada ao trocar a entidade (endpoint `ajax/dashboard_categories.php`).

### Migração
- Versão elevada para **3.2.0**. Nenhuma tabela ou coluna mudou; basta atualizar o plugin em **Configurar > Plugins**.

## [3.1.2] - 2026-12-02

### Corrigido
- **Horas trabalhadas e consumo** divergiam dos totais das tabelas: passam a somar as tarefas apontadas no período (data da tarefa), inclusive em chamados abertos antes dele, e deixam de contar tarefas de fora do período em chamados abertos nele. Vale para o Relatório Geral (tela, PDF e CSV), os cards do anexo PDF e o resumo dos e-mails.
- **Relatório Geral**: clientes que só tiveram horas em chamados abertos antes do período passam a aparecer na lista, e suas horas contratadas entram no total.

### Migração
- Versão elevada para **3.1.2**. Nenhuma tabela ou coluna mudou; basta atualizar o plugin em **Configurar > Plugins**.

## [3.1.1] - 2026-12-02

### Corrigido
- **Relatório por Cliente (chamados e SLA)**: passa a usar o mesmo critério do Dashboard de Chamados — entram os chamados abertos no período **ou** com tarefas apontadas no período (antes só os abertos no período, e chamados de meses anteriores trabalhados no mês ficavam de fora). As horas de cada chamado são as apontadas dentro do período. Vale para a tela, PDF, CSV e e-mails.

### Migração
- Versão elevada para **3.1.1**. Nenhuma tabela ou coluna mudou; basta atualizar o plugin em **Configurar > Plugins**.

## [3.1.0] - 2026-12-01

### Adicionado
- Botão **Exportar CSV** em cada tabela das telas: **Chamados** e **Horas por categoria** do Relatório por Cliente, **Horas contratadas x trabalhadas** do Relatório Geral, e **Chamados** e **Horas Categorias** do Dashboard de Chamados. O Relatório Geral e a tabela de chamados do Dashboard saem com as colunas escolhidas na tela, como o PDF (a barra de consumo fica só na tela). Os arquivos abrem direto no Excel em português (UTF-8 com BOM, separador `;`, vírgula decimal) e trazem o período no nome. Endpoints `front/report_csv.php` e `front/dashboard_csv.php`, com as mesmas permissões das telas.
- **Relatório Geral (horas x contrato)**: botão **Colunas** na tabela, igual ao do Dashboard de Chamados. Cada usuário escolhe quais colunas ver (Cliente, Contrato, Contratadas, Trabalhadas, Consumo e Barra de consumo), com "Marcar todas" e "Restaurar padrão". A escolha é salva por usuário (`glpi_configs`, contexto `plugin:relatorioglpicomercial:general`) e o **Exportar PDF** sai com as mesmas colunas (a barra de consumo fica só na tela). O padrão continua sendo o layout de antes.
- **Horas por Cliente** (Relatório Geral): filtros **Incluir os da lixeira** e **Incluir modelos (templates)** no formulário. Desmarcados por padrão; quando marcados, esses contratos entram na tabela e nos totais (respeitando a vigência no período), identificados como "(na lixeira)" / "(modelo)" ao lado do cliente e na coluna Contrato. O PDF e o CSV seguem os mesmos filtros; os e-mails automáticos nunca os incluem.

- **Horas por Cliente**: coluna opcional **Tipo do contrato** (`glpi_contracttypes`: banco de horas, suporte, projeto...; "Sem tipo" quando o contrato não tem), sortável como as demais, e filtro **Tipo do contrato** na tela. O filtro vale também para o PDF e o CSV; clicar no cabeçalho da coluna agrupa as linhas por tipo.

### Corrigido
- **Relatório Geral** e resumo dos e-mails comerciais: contratos na lixeira, modelos (templates) e contratos fora de vigência no período deixam de ser somados nas horas contratadas. A vigência usa a data de início, a duração e a renovação do contrato, como o GLPI (`Report::isContractInForce()`).

### Alterado
- A lógica de preferência de colunas foi extraída para `ColumnPreferences`, base comum do Dashboard (`DashboardColumns`) e do relatório geral (`GeneralReportColumns`).
- A configuração do envio por e-mail (**Grupos de Transmissão**, `front/transmissiongroup.php`) ganhou item próprio no menu **Ferramentas**, ao lado do Relatório Comercial e do Dashboard de Chamados (`TransmissionGroupMenu`), com o botão **+** para criar grupo para quem pode editar. Saíram os acessos antigos: o ícone de chave inglesa em **Configurar > Plugins** (hook `config_page`) e a engrenagem do item Relatório Comercial. As permissões das telas não mudaram; o item do menu aparece para quem tem leitura, que antes só abria a lista pela URL.

### Migração
- Versão elevada para **3.1.0**. Nenhuma tabela ou coluna mudou; basta atualizar o plugin em **Configurar > Plugins**.

## [3.0.0] - 2026-11-27

### Alterado
- **Plugin migrado para o GLPI 11.0.x** (`>= 11.0.0` e `< 11.0.99`), com as mesmas funcionalidades da 2.2.1. O GLPI 10 deixa de ser suportado: continue na 2.2.x se ainda estiver nele.
- Envio de e-mail pelo `GLPIMailer` do GLPI 11 (Symfony Mailer): cabeçalhos, destinatários, assunto, corpo HTML e anexos usam a API de `Email`, e o erro vem de `getError()`.
- PDFs (relatório por cliente, geral e dashboard) são devolvidos como resposta HTTP pelos scripts `front/*_pdf.php`, em vez de o TCPDF escrever cabeçalhos e bytes direto na saída.
- O GLPI 11 não codifica mais o `$_POST` em HTML nem exige valores já escapados para o SQL: removido o uso de `Sanitizer` (formulários, aba de anexo, pré-visualização e configuração de e-mail). Valores gravados pelo plugin no GLPI 10 ainda vêm codificados (`&#60;`) e são decodificados na leitura (`LegacyEncoding`).
- `QueryExpression` passa a vir de `Glpi\DBAL`, com o alias no segundo argumento; a migração do anexo (`hook.php`) não escapa mais o JSON à mão.
- Scripts `front/` e `ajax/` não incluem mais `inc/includes.php`, e erros de requisição lançam `BadRequestHttpException`.
- URLs do plugin usam o caminho `/plugins/relatorioglpicomercial/...` (o `Plugin::getWebDir()` está obsoleto no GLPI 11).
- Os gráficos do **Dashboard de Chamados** são desenhados em SVG, sem biblioteca: o GLPI 11 trocou o Chartist pelo ECharts.
- Removidos o `htmlescape()` de compatibilidade, o hook `csrf_compliant` (o GLPI 11 sempre valida o CSRF) e os `loadUserSession()` privados dos comandos de seed (o core agora tem um protegido, e o privado causava erro fatal).

### Migração
- Versão elevada para **3.0.0**, para o GLPI oferecer a atualização do plugin após o `db:update` do core. Nenhuma tabela ou coluna mudou.

## [2.2.1] - 2026-11-18
     
### Corrigido
- Aba **Relatório Comercial** do perfil: ao salvar com apenas uma permissão marcada (**Visualizar o dashboard de chamados**, **Visualizar o relatório comercial** ou **Configurar o envio automático por e-mail**), as três eram gravadas. O `Html::showCheckbox()` do GLPI envia um campo oculto `0` para cada checkbox desmarcado, e o formulário verificava apenas `isset()`; agora verifica o valor enviado. Perfis salvos antes desta versão podem estar com as três permissões e precisam ser revisados e salvos de novo.
- Os checkboxes da aba ficam travados (`readonly`) para quem não pode editar perfis; a opção usada antes (`disabled`) não existe no GLPI e era ignorada.

## [2.2.0] - 2026-11-06

### Adicionado
- Na aba **Destinatários** do grupo de transmissão, cada cliente pode selecionar um **grupo do GLPI**: os e-mails padrão dos usuários ativos do grupo são somados aos e-mails digitados, lidos no momento do envio (entrar ou sair do grupo vale para o próximo envio). Usuários do grupo sem e-mail são registrados no log do cron.
- Nova janela de dados **Intervalo de dias (mês anterior até mês vigente)** no agendamento do grupo de transmissão: o relatório cobre do dia X do mês anterior até o dia Y do mês do envio (ex.: 16/10 a 15/11, ou 05/10 a 10/11). Dias além do fim do mês são ajustados para o último dia; o formulário mostra o período que um envio feito hoje cobriria.

- Novo layout de PDF com a identidade visual Mindworks (modelo de `docs/email_tamplates`) para **Horas por Cliente**, **Relatório Comercial SLA** e **Dashboard de Chamados** (este em paisagem, com as colunas escolhidas na tela): faixa com o degradê azul → marinho, logo branca, selo do período e rodapé com a logo azul. O PDF de SLA ganhou os gráficos **SLA de Solução** e **Tipo do Chamado** e a coluna **SLA** (No prazo / Violado) na tabela de chamados; o de Horas por Cliente ganhou o card **Consumo**. Arquivos baixados: `relatorio-comercial-sla-{id}.pdf` e `relatorio-horas-por-cliente.pdf`.

### Migração
- Versão do plugin elevada para **2.2.0**, para que o GLPI ofereça a atualização e crie as colunas abaixo (sem isso, o dia inicial/final do intervalo não era salvo e o envio usava 01 a 31).
- Nova coluna `groups_id` nos clientes do grupo (padrão 0 = nenhum grupo).
- Novas colunas `window_start_day` (padrão 16) e `window_end_day` (padrão 15) nos grupos de transmissão.

### Alterado
- **Dashboard de Chamados**: a **Abertura** (coluna e filtro de período) passa a usar `glpi_tickets.date`, o mesmo campo do relatório por cliente e das queries do n8n, para que a mesma Abertura não saia diferente entre os relatórios. A coluna **Data do Chamado** foi removida por ficar idêntica à Abertura (quem a tinha selecionada não é afetado: chaves de coluna desconhecidas são ignoradas).
- **Relatório Geral (horas contratadas × trabalhadas)**: a tela e o PDF listam apenas clientes com contrato que tiveram chamado no período; clientes sem chamado ficam fora e suas horas contratadas não entram no total nem no % total (como o `t3 NATURAL JOIN t4` do fluxo n8n). Contrato com 0 hora é listado quando há chamado e não gera mais divisão por zero (0% sem horas trabalhadas, 100% com horas trabalhadas). O envio por e-mail continua incluindo todos os clientes com contrato. Comando `plugins:relatorioglpicomercial:seed_zero_contract` cria um cliente de exemplo.
- Corpo padrão do e-mail do relatório comercial (`templates/mail/default_body_comercial.html`) substituído pelo layout Mindworks de `docs/email_body/MINDWORKS_EMAIL_Relatório_Suporte_Especializado_body.html`: topo marinho com linha ciano, tabela de identificação (cliente, período, horas, utilização, gerado em) e rodapé azul com a logo.
- O seed de dados de demonstração (`plugins:relatorioglpicomercial:seed_demo_data`) passa a gerar os chamados dentro de um único mês (opção `--month=AAAA-MM`, padrão: mês atual), sem datas no futuro. Inclui cliente com utilização acima de 100%, origens, localizações, status variados, SLAs de atendimento/solução no prazo e violados e notas de satisfação.

## [1.3.0] - 2026-10-23

### Adicionado
- **Anexo PDF no layout Mindworks** (`AttachmentComposer`, `AttachmentPdfDocument`), baseado no modelo `docs/email_tamplates/MINDWORKS_Relatório_Suporte_Especializado (1).html`: capa, aviso de confidencialidade, identificação do documento, sumário com números de página, painel de indicadores, relatório de chamados (Dashboard com gráficos e tabela), relatório comercial, justificativas e termo de aceite.
- Card **Anexo PDF** no grupo de transmissão (`AttachmentForm`): escolha e ordem das páginas, títulos, rodapés, textos com marcadores, metas de SLA e colunas da tabela de chamados (`AttachmentConfig`).
- **Pré-visualização** do anexo no formulário do grupo, com os valores ainda não salvos (`ajax/attachment_preview.php`).
- Dados do anexo por cliente (nº do contrato, responsável e cargo do aceite) na lista de destinatários.
- Painel de indicadores calculado a partir dos SLAs do dashboard (`AttachmentIndicators`).
- Testes `AttachmentConfigTest` e `AttachmentIndicatorsTest`.

### Alterado
- O PDF anexado pelos grupos passa a ser o relatório Mindworks, com nome de arquivo configurável; os PDFs baixados nas telas não mudam.
- Cards e gráficos de rosca do PDF foram extraídos de `ReportPdfDocument` para o trait `PdfCharts`. Os gráficos se adaptam a quatro painéis por linha.

### Migração
- Novas colunas `attachment_config` (grupos) e `contract_number`, `client_rep_name` e `client_rep_title` (clientes do grupo). Os grupos existentes recebem a configuração padrão do anexo.

## [1.2.0] - 2026-10-05

### Adicionado
- **Grupos de transmissão** para envio de relatórios por e-mail. Cada grupo possui tipo de relatório, agendamento, template, anexos e destinatários por entidade (`TransmissionGroup`, `TransmissionGroupEntity`).
- Telas de listagem e formulário dos grupos de transmissão (`front/transmissiongroup.php` e `front/transmissiongroup.form.php`).
- Envio por e-mail do **Dashboard de Chamados**, além do relatório comercial, com template padrão próprio (`templates/mail/default_body_dashboard.html`).
- Script `tools/sync-glpi-v10.ps1`.
- Testes para renderização de variáveis, validação de destinatários e agendamento (`ReportMailerTest`, `ReportSchedulerTest`, `TransmissionGroupEntityTest`).

### Alterado
- A configuração global única de e-mail foi substituída por grupos de transmissão nomeados. O cron e o e-mail de teste processam cada grupo de forma independente.
- Template padrão do relatório comercial renomeado de `default_body.html` para `default_body_comercial.html`.
- Atualização do README com a documentação dos grupos de transmissão.

### Removido
- `MailConfig` e a tela `front/config.form.php`, substituídos pelos grupos de transmissão. `EntityMailConfig` foi renomeada para `TransmissionGroupEntity`.

### Migração
- As configurações de e-mail existentes são migradas automaticamente para um grupo padrão, sem perda do comportamento atual.

## [1.1.0] - 2026-09-28

### Adicionado
- **Permissão própria do dashboard** (`Report::DASHBOARD_RIGHTNAME`), independente da permissão de relatórios.
- Checkbox no perfil para conceder o acesso ao dashboard separadamente.
- **Exportação do dashboard em PDF** (`front/dashboard_pdf.php`) em A4 paisagem, com KPIs, gráficos de rosca e tabela de chamados. A tabela usa heurísticas de largura e alinhamento das colunas e fontes adaptativas.
- Botão "Exportar PDF" na tela do dashboard.
- `DashboardReport::filtersFromRequest` para normalizar os filtros da requisição, com teste unitário.

### Alterado
- Páginas e endpoints AJAX do dashboard passam a usar a nova permissão.
- `ReportPdfDocument` ganhou desenho de gráficos de rosca, legendas e suporte a orientação da página.
- Ajuste no template PDF do dashboard.

### Migração
- Perfis que já tinham permissão de leitura em relatórios recebem automaticamente a permissão do dashboard. A desinstalação remove as duas permissões.

## [1.0.0] - 2026-09-25

Funcionalidades do dashboard desenvolvidas nesta branch, antes da introdução da permissão própria. O `setup.php` ainda marcava a versão 1.0.0 nesses commits.

### Adicionado
- **Dashboard de Chamados** no menu Ferramentas, com:
  - filtros por período, entidade, categoria, status e analista;
  - gráficos de rosca de SLA e de tipo de chamado;
  - resumo de KPIs;
  - horas por categoria;
  - tabela detalhada com horas previstas e registradas e métricas de satisfação.
- **Colunas configuráveis** na tabela de chamados, por usuário. A escolha é salva em `glpi_configs` e pode ser restaurada ao padrão pelo endpoint `ajax/dashboard_columns.php`.
- Novos dados na tabela: entidade, datas, impacto, grupos solicitante e atribuído, e estatísticas de SLA.
- **SLA de atendimento**, além do SLA de solução. O estado do SLA passa a considerar chamados em andamento, com rótulos e semântica de status alinhados à tabela do GLPI.
- Dados de demonstração (seed) com datas históricas de SLA de atendimento.
- Testes para as colunas, a sanitização e o comportamento das métricas de SLA (`DashboardReportTest`).
- Especificações de funcionalidade em `docs/feature/` e documentação no README.

### Alterado
- Novo layout do dashboard e dos gráficos de rosca.

## [Compatibilidade GLPI 10] - 2026-09-23

### Adicionado
- Camada de compatibilidade com o GLPI 10.0.x, incluindo uma implementação de `htmlescape()` usada quando o helper não existe.
- Carregamento do core do GLPI nos front controllers do plugin.
- Helper de bootstrap de sessão de usuário para o seed de dados de demonstração.

### Corrigido
- Codificação HTML dos valores de POST no GLPI 10 em `MailConfig`. Assunto e corpo salvos já codificados são reparados ao carregar, e os valores são escapados antes de gravar, o que evita consultas quebradas e injeção.
- Acesso ao relatório e emissão correta de aliases nas consultas ao banco no GLPI 10.
- Namespace do `QueryExpression`.
- Tratamento de parâmetros inválidos.
- Rótulos de "gerado em" quebrando linha nas visualizações exportadas.

### Alterado
- Faixa de versões do GLPI suportadas e metadados do plugin (`relatorioglpicomercial.xml`).
- APIs exclusivas do GLPI 11 substituídas por equivalentes do 10.x.
- Montagem do e-mail e do PDF adaptada ao fluxo do GLPI 10.

## [Inicial] - 2026-09-18

- Commit inicial do plugin Relatório GLPI Comercial.
