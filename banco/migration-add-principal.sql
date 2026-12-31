# suportar múltiplos endereços com um principal para cada usuário

USE marketplace;

# adicionar coluna de endereço principal
ALTER TABLE enderecos ADD COLUMN principal TINYINT(1) DEFAULT 0;