FROM ubuntu:latest

RUN apt-get update
RUN apt-get install -y curl
RUN rm -rf /var/lib/apt/lists/*

RUN curl -fsSL https://claude.ai/install.sh -o /root/install.sh
RUN chmod +x /root/install.sh
RUN echo 'export PATH="$HOME/.local/bin:$PATH"' >> /root/.bashrc
