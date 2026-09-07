async function carregarUsuarioAtual() {
    const saudacao = document.getElementById('user-greeting');
    const logout = document.getElementById('logout');
    const addresses = document.getElementById('user-addresses');

    try {
        const response = await fetch('../controller/buyerAuth.php?auth=1', {
            credentials: 'same-origin'
        });

        if (!response.ok) {
            const body = await response.json().catch(() => ({}));
            console.warn('Sessão não disponível:', body.error || 'Usuário não autenticado.');
            return;
        }

        const session = await response.json();

        if (session.isLoggedIn) {
            saudacao.textContent = 'Bem-vindo, ';
            const userName = document.createElement('strong');
            userName.textContent = session.userName;
            saudacao.appendChild(userName);
            saudacao.hidden = false;
            logout.href = session.logoutUrl;
            logout.hidden = false;
            addresses.hidden = false;
            return;
        }
    } catch (error) {
        console.error('Erro ao carregar usuario:', error);
    }

    saudacao.hidden = true;
    logout.hidden = true;
    addresses.hidden = true;
}

document.addEventListener('DOMContentLoaded', carregarUsuarioAtual);
