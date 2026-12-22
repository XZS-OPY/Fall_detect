# 数据库安全配置

不要把实际密码写进代码、Git 仓库、网页目录或终端命令历史。此前公开过的数据库密码应视为泄露，必须更换（或确认旧密码已失效）。

- 在服务器创建非 root 的专用 MySQL 账号，仅授予业务所需权限。摄像头客户端优先使用经过认证的 HTTPS 上传接口；旧版 Python 直连仅限受信任网络。
- 通过受保护的服务环境配置注入 FALL_DB_HOST、FALL_DB_PORT、FALL_DB_NAME、FALL_DB_USER、FALL_DB_PASSWORD。PHP-FPM 可能清除环境变量，需在对应 pool 配置显式传入这些变量，保证配置文件只有管理员可访问，再安全重载。Python 程序继承这些环境变量；如使用本地 .env，请按下文配置。
- 分别为网页和旧 Python 客户端配置不同低权限账号。先验证登录、记录查询及测试上传，再使旧密码失效；如泄露凭据仍有效，优先撤销并控制风险。
- 检查数据库访问日志及其他账号密码复用情况。Git 历史仍会保留旧值，清理 Git 历史需协调其他工作副本，不能代替更换密码。

## Python 本地配置（main 分支）

1. 在运行 Python 的环境中安装：`python -m pip install python-dotenv`。
2. 将 `.env.example` 复制为 `.env`，与 `fall_detect.py` 放在同一目录。
3. 在本地 `.env` 填写真实数据库信息。部署环境已有同名系统变量时，系统变量优先；请确保填入的账号不是 root。
4. 运行 `python fall_detect.py`。不要将真实 `.env` 放入网站公开目录，也不要通过 GitHub 网页手动上传。
5. 使用 `git check-ignore -v .env` 检查忽略规则。如果曾追踪过 `.env`，先用 `git rm --cached -- .env` 取消追踪（保留本地文件）。已公开的凭据仍需更换。
