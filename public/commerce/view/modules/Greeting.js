async function carregarUsuarioAtual() {
    const saudacao = document.getElementById('user-greeting');
    const logout = document.getElementById('logout');
    //const loginLink = document.getElementById('login-link');

    try {
        const response = await fetch('../controller/buyerAuth.php?auth=1');
        if (!response.ok) {
            throw new Error('Nao foi possivel carregar a sessao.');
        }

        const session = await response.json();

        if (session.isLoggedIn) {
            saudacao.textContent = 'Bem-vindo, ';
            const userName = document.createElement('strong');
            userName.textContent = session.userName;
            saudacao.appendChild(userName);
            saudacao.hidden = false;
            logout.href = session.logoutUrl;
            return;
        }

    } catch (error) {
        console.error('Erro ao carregar usuario:', error);
    }
}

document.addEventListener('DOMContentLoaded', carregarUsuarioAtual);
