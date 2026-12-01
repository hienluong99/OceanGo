import Fastify from 'fastify';

const fastify = Fastify({ logger: true });

fastify.get('/health', async () => {
  return {
    service: 'oceango-sync-gateway',
    status: 'ok',
    timestamp: new Date().toISOString(),
  };
});

const port = Number(process.env.SYNC_GATEWAY_PORT || 4000);

try {
  await fastify.listen({ port, host: '0.0.0.0' });
} catch (err) {
  fastify.log.error(err);
  process.exit(1);
}
