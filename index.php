<?php

session_start();


$servername = 'localhost';
$banco = 'opina';
$username = 'root';
$password = '';


$conexao = null;

try {
   
    $conexao = new PDO("mysql:host=$servername;dbname=$banco;charset=utf8", $username, $password);
    
    $conexao->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    
    echo "<div style='color: red; padding: 10px; border: 1px solid red; margin: 10px;'>Erro de Conexão com o Banco de Dados: " . $e->getMessage() . "</div>";
    
    exit;
}


$page = isset($_GET['page']) ? $_GET['page'] : (isset($_SESSION['id']) ? 'home_logado' : 'entrada');
$userId = isset($_SESSION['id']) ? $_SESSION['id'] : null;
$userName = isset($_SESSION['nome']) ? $_SESSION['nome'] : 'Visitante';


$feedback_message = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        
        
        case 'salvar_usuario':
            $nome = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_STRING);
            $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
            $senha = $_POST['senha']; 

            if (empty($nome) || empty($email) || empty($senha)) {
                $feedback_message = "Todos os campos de cadastro são obrigatórios.";
                break;
            }

            try {
                
                $comando = "INSERT INTO `usuarios` (`nome`, `email`, `senha`) VALUES (:nome, :email, :senha)";
                $sth = $conexao->prepare($comando);
                
                $senha_hash = $senha; 

                $resultado = $sth->execute([
                    ':nome' => $nome,
                    ':email' => $email,
                    ':senha' => $senha_hash
                ]);

                if ($resultado) {
                    $feedback_message = "Usuário ($nome) salvo com sucesso! Faça login.";
                    
                    header('Location: index.php?page=entrada&message=' . urlencode($feedback_message));
                    exit;
                } else {
                    $feedback_message = "Erro ao salvar o usuário.";
                }

            } catch (PDOException $e) {
                
                if ($e->getCode() == '23000') {
                     $feedback_message = "Erro: O email '$email' já está cadastrado.";
                } else {
                    $feedback_message = "Erro ao salvar: " . $e->getMessage();
                }
            }
            break;

        
        case 'recebe_entrada':
            $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
            $senha = $_POST['senha']; 
            
            if (empty($email) || empty($senha)) {
                $feedback_message = "Preencha e-mail e senha para entrar.";
                break;
            }

            try {
                
                $comando = "SELECT `id`, `nome`, `senha` FROM `usuarios` WHERE `email` = :email";
                $sth = $conexao->prepare($comando);
                $sth->execute([':email' => $email]);
                
                $linha = $sth->fetch(PDO::FETCH_ASSOC);

                
                if ($linha && $linha['senha'] == $senha) { 
                    $_SESSION['id'] = $linha['id'];
                    $_SESSION['nome'] = $linha['nome'];
                    $feedback_message = "Bem-vindo, {$linha['nome']}!";
                    
                   
                    header('Location: index.php?page=home_logado');
                    exit;
                } else {
                    $feedback_message = "Usuário ou senha inválidos.";
                }
            } catch (PDOException $e) {
                $feedback_message = "Erro durante o login: " . $e->getMessage();
            }
            break;
            
       
        case 'cadastrar_comentario':
            
            if (!$userId) {
                $feedback_message = "Você precisa estar logado para comentar.";
                break;
            }

            $id_produto = filter_input(INPUT_POST, 'id_produto', FILTER_VALIDATE_INT);
            $comentario = filter_input(INPUT_POST, 'comentario', FILTER_SANITIZE_STRING);

            if (!$id_produto || empty($comentario)) {
                $feedback_message = "ID do produto inválido ou comentário vazio.";
                break;
            }
            
            try {
                $comando = "INSERT INTO `comentarios` (`id_produto`, `id_comentador`, `comentario`, `data_criacao`) VALUES (:id_produto, :id_comentador, :comentario, NOW())";
                $sth = $conexao->prepare($comando);
                
                $resultado = $sth->execute([
                    ':id_produto' => $id_produto,
                    ':id_comentador' => $userId,
                    ':comentario' => $comentario
                ]);

                if ($resultado) {
                    $feedback_message = "Comentário salvo com sucesso para o Produto ID: $id_produto!";
                } else {
                    $feedback_message = "Erro ao salvar o comentário.";
                }
            } catch (PDOException $e) {
                $feedback_message = "Erro ao salvar comentário: " . $e->getMessage();
            }
            break;
    }
}


if ($page === 'sair') {
    
    $_SESSION = array();

    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
    
    
    $feedback_message = "Sessão encerrada com sucesso!";
   
    header('Location: index.php?page=entrada&message=' . urlencode($feedback_message));
    exit;
}


if (isset($_GET['message'])) {
    $feedback_message = htmlspecialchars($_GET['message']);
}


?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema Opina | Backend PHP/PDO</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f9; color: #333; margin: 0; padding: 0; }
        .container { max-width: 800px; margin: 40px auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); }
        h1 { color: #007bff; text-align: center; margin-bottom: 20px; }
        .nav { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eee; padding-bottom: 15px; margin-bottom: 30px; }
        .nav a { text-decoration: none; color: #007bff; padding: 8px 15px; border-radius: 6px; transition: background-color 0.3s; }
        .nav a:hover { background-color: #e9f5ff; }
        .nav-status { font-weight: bold; color: #333; }
        form { background: #f9f9f9; padding: 20px; border-radius: 8px; border: 1px solid #ddd; }
        label { display: block; margin-bottom: 8px; font-weight: bold; color: #555; }
        input[type="text"], input[type="email"], input[type="password"], textarea { width: 100%; padding: 12px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; }
        input[type="submit"] { background-color: #007bff; color: white; padding: 12px 20px; border: none; border-radius: 6px; cursor: pointer; font-size: 16px; transition: background-color 0.3s; }
        input[type="submit"]:hover { background-color: #0056b3; }
        .feedback { padding: 15px; margin-bottom: 20px; border-radius: 8px; font-weight: bold; }
        .feedback.success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .feedback.error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .product-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; }
        .product-card { border: 1px solid #ddd; padding: 15px; border-radius: 8px; text-align: center; }
        .product-card h3 { margin-top: 0; color: #28a745; }
        .product-card a { display: inline-block; background-color: #28a745; color: white; padding: 8px 15px; border-radius: 6px; text-decoration: none; margin-top: 10px; }
        .product-card a:hover { background-color: #1e7e34; }
        .comentarios-section { margin-top: 40px; padding-top: 20px; border-top: 1px dashed #ccc; }
        .comentarios-list { max-height: 200px; overflow-y: auto; padding: 10px; background: #fafafa; border-radius: 6px; border: 1px solid #eee; margin-bottom: 20px; }
        .comentario { border-bottom: 1px dotted #eee; padding: 10px 0; font-size: 0.9em; }
        .comentario:last-child { border-bottom: none; }
        .comentario strong { color: #007bff; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Sistema Opina</h1>

        <?php if ($feedback_message): ?>
            <div class="feedback <?= (strpos($feedback_message, 'sucesso') !== false || strpos($feedback_message, 'Bem-vindo') !== false) ? 'success' : 'error' ?>">
                <?php echo htmlspecialchars($feedback_message); ?>
            </div>
        <?php endif; ?>

        <div class="nav">
            <div class="links">
                <?php if ($userId): ?>
                    <a href="index.php?page=home_logado">Home</a>
                    <a href="index.php?page=produtos">Produtos</a>
                    <a href="index.php?page=sair">Sair</a>
                <?php else: ?>
                    <a href="index.php?page=entrada">Login</a>
                    <a href="index.php?page=recebe_usuario">Cadastro</a>
                <?php endif; ?>
            </div>
            <div class="nav-status">
                Olá, <?php echo htmlspecialchars($userName); ?>
            </div>
        </div>

        <?php
       
        if ($page === 'entrada'):
        ?>
            <h2>Entrar no Sistema</h2>
            <form action="index.php" method="POST">
                <input type="hidden" name="action" value="recebe_entrada">
                <label for="email">E-mail:</label>
                <input type="email" name="email" required><br>
                <label for="senha">Senha:</label>
                <input type="password" name="senha" required><br>
                <input type="submit" value="Entrar">
            </form>

        <?php
       
        elseif ($page === 'recebe_usuario'):
        ?>
            <h2>Cadastre-se</h2>
            <form action="index.php" method="POST">
                <input type="hidden" name="action" value="salvar_usuario">
                <label for="nome">Nome:</label>
                <input type="text" name="nome" required><br>
                <label for="email">E-mail:</label>
                <input type="email" name="email" required><br>
                <label for="senha">Senha:</label>
                <input type="password" name="senha" required><br>
                <input type="submit" value="Cadastrar">
            </form>

        <?php
      
        elseif ($page === 'home_logado'):
            if (!$userId) {
                header('Location: index.php?page=entrada&message=' . urlencode('Você precisa estar logado para acessar esta página.'));
                exit;
            }
        ?>
            <h2>Bem-vindo(a) ao Sistema Opina, <?php echo htmlspecialchars($userName); ?>!</h2>
            <p>Seu ID de usuário na sessão é: **<?php echo $userId; ?>**</p>
            <p>Use a seção "Produtos" para deixar seus comentários.</p>
            
        <?php
       
        elseif ($page === 'produtos'):
            if (!$userId) {
                header('Location: index.php?page=entrada&message=' . urlencode('Você precisa estar logado para acessar os produtos.'));
                exit;
            }
            $produtos = [
                ['id' => 101, 'nome' => 'Smartwatch Pro 5'],
                ['id' => 102, 'nome' => 'Fone de Ouvido X3'],
                ['id' => 103, 'nome' => 'Notebook Gamer G900'],
            ];
        ?>
            <h2>Lista de Produtos</h2>
            <div class="product-list">
                <?php foreach ($produtos as $produto): ?>
                    <div class="product-card">
                        <h3><?php echo htmlspecialchars($produto['nome']); ?></h3>
                        <p>ID: <?php echo $produto['id']; ?></p>
                       
                        <a href="index.php?page=detalhe_produto&id=<?php echo $produto['id']; ?>">Ver Detalhes e Comentar</a>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php
        
        elseif ($page === 'detalhe_produto'):
            if (!$userId) {
                header('Location: index.php?page=entrada&message=' . urlencode('Você precisa estar logado.'));
                exit;
            }
            $id_produto = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$id_produto) {
                echo "<p class='feedback error'>Produto não encontrado.</p>";
                exit;
            }

            
            $produtos = [
                101 => 'Smartwatch Pro 5',
                102 => 'Fone de Ouvido X3',
                103 => 'Notebook Gamer G900'
            ];
            $nome_produto = $produtos[$id_produto] ?? "Produto Desconhecido";
            
            
            $comentarios = [];
            try {
                $comando_comentarios = "SELECT c.comentario, c.data_criacao, u.nome 
                                        FROM comentarios c 
                                        JOIN usuarios u ON c.id_comentador = u.id 
                                        WHERE c.id_produto = :id_produto 
                                        ORDER BY c.data_criacao DESC";
                $sth_comentarios = $conexao->prepare($comando_comentarios);
                $sth_comentarios->execute([':id_produto' => $id_produto]);
                $comentarios = $sth_comentarios->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                echo "<p class='feedback error'>Erro ao carregar comentários: " . $e->getMessage() . "</p>";
            }
        ?>
            <h2>Detalhes do Produto: <?php echo htmlspecialchars($nome_produto); ?> (ID: <?php echo $id_produto; ?>)</h2>
            
        
            <div class="comentarios-section">
                <h3>Deixar um Comentário</h3>
                <form action="index.php" method="POST">
                    <input type="hidden" name="action" value="cadastrar_comentario">
                    
                    <input type="hidden" name="id_produto" value="<?php echo $id_produto; ?>">
                    
                    <label for="comentario">Seu Comentário:</label>
                    <textarea name="comentario" rows="4" required></textarea><br>
                    
                    <input type="submit" value="Enviar Comentário">
                </form>

                <br>
                <h3>Comentários Anteriores</h3>
                <div class="comentarios-list">
                    <?php if (empty($comentarios)): ?>
                        <p>Ainda não há comentários para este produto.</p>
                    <?php else: ?>
                        <?php foreach ($comentarios as $comentario): ?>
                            <div class="comentario">
                                <p>
                                    <strong><?php echo htmlspecialchars($comentario['nome']); ?></strong> 
                                    (<?php echo date('d/m/Y H:i', strtotime($comentario['data_criacao'])); ?>)
                                    <br><?php echo nl2br(htmlspecialchars($comentario['comentario'])); ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        <?php
       
        ?>
            <h2>Página Não Encontrada</h2>
            <p>Use o menu para navegar ou volte para a <a href="index.php?page=home_logado">Home</a>.</p>
        <?php
       
        else:
            header('Location: index.php?page=entrada&message=' . urlencode('Página não encontrada ou acesso restrito. Faça login.'));
            exit;
        endif;
        ?>

    </div>
</body>
</html>
