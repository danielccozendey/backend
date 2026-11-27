Parte A: Exercícios Teóricos de Fixação
1. Protocolo Stateless
O protocolo HTTP é stateless (sem estado), o que significa que cada requisição é tratada de forma independente sem reter automaticamente o contexto de requisições anteriores. Cookies e sessões permitem associar requisições sucessivas a um mesmo usuário ou fluxo de autenticação.

2. Cookies vs. Sessões
Cookies ficam armazenados no navegador do cliente e trafegam nas requisições, enquanto $_SESSION mantém os dados no servidor referenciados por um identificador de sessão. Armazenar informações confidenciais em $_SESSION é mais seguro porque evita expor dados sensíveis no lado do cliente.

3. A Flag HttpOnly
A flag httponly => true impede que scripts no navegador (como JavaScript acessando document.cookie) leiam ou alterem o cookie de sessão. Assim, mesmo diante de uma falha de XSS, o cookie fica inacessível via script cliente, reduzindo o risco de roubo do identificador de sessão.

4. A Flag SameSite
SameSite=Lax restringe o envio de cookies em requisições cross-site de forma a mitigar ataques de Cross-Site Request Forgery (CSRF), permitindo o envio apenas em navegações top-level seguras (como links GET).

5. Ataque de Fixação de Sessão
O Session Fixation ocorre quando um invasor induz o uso de um identificador de sessão conhecido antes da autenticação. Chamar session_regenerate_id(true) após o login troca o ID e invalida o anterior, impedindo que o invasor reutilize uma sessão pré-fixada.

6. MD5 e Rainbow Tables
Algoritmos rápidos como MD5 e SHA-256 permitem alto volume de tentativas de adivinhação sem custo computacional ajustável para senhas. Rainbow Tables aceleram a quebra de hashes sem salt por meio de tabelas pré-computadas de correspondência entre valores de entrada e hashes.

7. O Papel do Salt
O Salt é um valor aleatório único combinado à senha antes do hash, garantindo que senhas iguais gerem hashes distintos no banco e neutralizando tabelas pré-computadas.

8. Argon2id vs Bcrypt
O Argon2id permite ajustar explicitamente memória, tempo e paralelismo, dificultando ataques paralelos em GPUs e ASICs por exigir maior largura de banda e memória por thread do que o Bcrypt.

9. Timing Attacks
A função password_verify() realiza comparação segura contra variações de tempo e valida os parâmetros do hash, evitando inferência por diferença de tempo que pode ocorrer em comparações não constantes como ===.