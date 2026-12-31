\set ON_ERROR_STOP 1
insert into auth.users(id,email,last_sign_in_at) values
('00000000-0000-0000-0000-0000000000a1','ana@teste.test',now()-interval '1 day'),('00000000-0000-0000-0000-0000000000a2','beto@teste.test',null),('00000000-0000-0000-0000-0000000000b1','caio@teste.test',now()-interval '40 day');
select set_config('request.jwt.claim.sub','00000000-0000-0000-0000-0000000000a1',false); select criar_oficina('Oficina Alfa','Ana Teste') as alfa \gset
select set_config('request.jwt.claim.sub','00000000-0000-0000-0000-0000000000b1',false); select criar_oficina('Oficina Beta','Caio Teste') as beta \gset
insert into usuarios(id,oficina_id,nome,email,funcao) values('00000000-0000-0000-0000-0000000000a2',:'alfa','Beto Teste','beto@teste.test','mecanico');
insert into clientes(oficina_id,nome) values(:'alfa','Cliente 1'),(:'alfa','Cliente 2');
insert into auth.sessions(user_id) values('00000000-0000-0000-0000-0000000000a2');
select set_config('request.jwt.claim.sub','',false);
alter role painel_app login password 'senha-local-de-teste';
-- Beta contratou pelo Asaas e tem uma cobrança aberta.
insert into painel.asaas_contratacoes(id,oficina_id,plano_id,ciclo,valor_centavos,situacao,assinatura_id)
values('00000000-0000-0000-0000-0000000000c1',:'beta','profissional','mensal',11990,'ativa','sub_beta');
insert into painel.asaas_cobrancas(id,oficina_id,contratacao_id,situacao,valor_centavos,vencimento,link)
values('pay_beta',:'beta','00000000-0000-0000-0000-0000000000c1','aguardando',11990,_hoje_brasil(),'https://asaas.test/i/beta');
insert into painel.asaas_avisos(id,tipo,dados,tentativas,erro)
values('evt_falha','PAYMENT_RECEIVED','{"payment":{"id":"pay_x"}}',3,'Falha de exemplo');
