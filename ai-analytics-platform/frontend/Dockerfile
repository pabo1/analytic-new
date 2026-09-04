FROM node:22.23.2-alpine AS build
WORKDIR /app
# npm 10.9.x, поставляемый с node:22.23.2-alpine, падает с "Cannot read properties
# of null (reading 'edgesOut')" на резолве этого дерева зависимостей -
# известный баг arborist, чинится апдейтом npm.
RUN npm install -g npm@latest
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM node:22.23.2-alpine
WORKDIR /app
ENV NODE_ENV=production
COPY --from=build /app/.output ./.output
EXPOSE 3000
CMD ["node", ".output/server/index.mjs"]
