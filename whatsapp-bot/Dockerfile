FROM node:22-bookworm-slim
WORKDIR /app
COPY package*.json ./
RUN npm ci --omit=dev --no-fund --no-audit && mkdir -p /data && chown node:node /data
COPY src/ ./src/
ENV NODE_ENV=production HOST=0.0.0.0 PORT=3001 AUTH_SESSION_DIR=/data/auth_session DELIVERY_STORE_DIR=/data/deliveries
USER node
EXPOSE 3001
CMD ["node", "src/index.js"]
