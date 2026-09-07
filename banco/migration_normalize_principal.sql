--antes acabei fazendo o código setar tudo como principal
--para corrigir, mantém somente o endereço mais antigo como principal em cada usuário
USE marketplace;

UPDATE enderecos
SET principal = 0;

UPDATE enderecos e
JOIN (
    SELECT usuario_id, MIN(id) AS id_principal
    FROM enderecos
    GROUP BY usuario_id
) principais ON principais.id_principal = e.id
SET e.principal = 1;