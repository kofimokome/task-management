FROM shinsenter/laravel:php8.3

# Install prerequisites AND headless browser dependencies for Puppeteer
RUN apt-get update && apt-get install -y \
    curl \
    gnupg \
    ca-certificates \
    lsb-release \
    libnspr4 \
    libnss3 \
    libatk1.0-0 \
    libatk-bridge2.0-0 \
    libcups2 \
    libdrm2 \
    libxkbcommon0 \
    libxcomposite1 \
    libxdamage1 \
    libxext6 \
    libxfixes3 \
    libxrandr2 \
    libgbm1 \
    libpango-1.0-0 \
    libasound2 \
    fonts-liberation \
    fontconfig

# 1. Clean out any corrupted files from previous failed runs
RUN rm -f /etc/apt/sources.list.d/docker.list /etc/apt/keyrings/docker.gpg

# 2. Get the exact OS identifier (debian or ubuntu) dynamically
RUN mkdir -p /etc/apt/keyrings && \
    . /etc/os-release && \
    curl -fsSL "https://download.docker.com/linux/${ID}/gpg" | gpg --dearmor -o /etc/apt/keyrings/docker.gpg

# 3. Add the exact matching repository distribution path
RUN . /etc/os-release && \
    echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.gpg] https://download.docker.com/linux/${ID} $(lsb_release -cs) stable" | tee /etc/apt/sources.list.d/docker.list > /dev/null

# 4. Run update and install the CLI tools safely
RUN apt-get update && apt-get install -y \
    docker-ce-cli \
    docker-compose-plugin

# Install build dependencies required by PECL compilation
RUN apt-get update && apt-get install -y \
    autoconf \
    build-essential \
    gcc \
    make

RUN pecl channel-update pecl.php.net
RUN pecl install pcov && docker-php-ext-enable pcov

# 5. Install Node.js (LTS v22) and npm
RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - && \
    apt-get install -y nodejs

# Clean up apt caches to keep the image slim
RUN apt-get clean && rm -rf /var/lib/apt/lists/*
