---
AIGC:
    Label: "1"
    ContentProducer: 001191440300708461136T1XGW3
    ProduceID: ba16a4e94c0f62ebdb45e62a187523b1_8403fa44f9c811f181d1525400cd780f
    ReservedCode1: qj27Xmib2q9ig5DN9sNhrPcr34uWl9gRP2BA0zGx677GAFsJimu1q1+5LKjZg12zesxq8vxg36jmkwLL2A6782KH+RFYm81prw4yPPG98ySNE8+dO6fsjPRW43pya/cbX7ezCPzXBkJkawMPcaKrabBagjykjpqzjsM1yASwlxGruCYpXde6y26b2N0=
    ContentPropagator: 001191440300708461136T1XGW3
    PropagateID: ba16a4e94c0f62ebdb45e62a187523b1_8403fa44f9c811f181d1525400cd780f
    ReservedCode2: qj27Xmib2q9ig5DN9sNhrPcr34uWl9gRP2BA0zGx677GAFsJimu1q1+5LKjZg12zesxq8vxg36jmkwLL2A6782KH+RFYm81prw4yPPG98ySNE8+dO6fsjPRW43pya/cbX7ezCPzXBkJkawMPcaKrabBagjykjpqzjsM1yASwlxGruCYpXde6y26b2N0=
---

# EMQX REST API 全量接口清单

> 来源：`http://127.0.0.1:18083/api-docs/swagger.json` 自动解析，非手工整理。  
> 版本：EMQX API 5.8.8　Base path：`/api/v5`　生成日期：2026-12-17

## 总览

| 指标 | 数值 |
| --- | --- |
| 版本 | EMQX API 5.8.8 |
| path 数量 | 194 |
| 接口（method+path）数量 | 293 |
| 分组（tag）数量 | 39 |
| 已废弃接口 | 1 |
| GET / POST / PUT / DELETE / PATCH | 125 / 71 / 55 / 42 / 0 |

## 分组索引

| 分组 | 接口数 | 说明 |
| --- | --- | --- |
| [API Keys](#api-keys) | 5 | API 密钥 |
| [Actions](#actions) | 13 | 规则动作 |
| [Alarms](#alarms) | 3 | 告警 |
| [Authentication](#authentication) | 14 | 认证器（密码/JWT/MySQL/Redis/HTTP 等） |
| [Authorization](#authorization) | 25 | 认证/授权（登录、JWT、MFA、OAuth2、SSO） |
| [Auto Subscribe](#auto-subscribe) | 2 | 自动订阅 |
| [Banned](#banned) | 4 | 封禁 |
| [Bridges](#bridges) | 11 | 桥接（旧版） |
| [Clients](#clients) | 14 | MQTT 客户端（在线会话） |
| [Cluster](#cluster) | 6 | 集群管理 |
| [CoAP Gateways](#coap-gateways) | 1 | CoAP 网关 |
| [Configs](#configs) | 17 | 配置中心（任意配置项读写） |
| [Connectors](#connectors) | 9 | 连接器 |
| [Dashboard](#dashboard) | 8 | Dashboard 用户/SSO |
| [Data Backup](#data-backup) | 6 | 数据备份 |
| [Error Codes](#error-codes) | 2 | 错误码 |
| [ExHook](#exhook) | 7 | ExHook 扩展钩子 |
| [Gateway Authentication](#gateway-authentication) | 11 | 网关认证 |
| [Gateway Clients](#gateway-clients) | 6 | 网关客户端 |
| [Gateway Listeners](#gateway-listeners) | 14 | 网关监听器 |
| [Gateways](#gateways) | 4 | 网关总览 |
| [Listeners](#listeners) | 10 | MQTT 监听器 |
| [LwM2M Gateways](#lwm2m-gateways) | 4 | LwM2M 网关 |
| [MQTT](#mqtt) | 13 | MQTT 订阅/主题 |
| [Metrics](#metrics) | 7 | 指标 |
| [Monitor](#monitor) | 5 | 监控 |
| [Nodes](#nodes) | 4 | 集群节点 |
| [Plugins](#plugins) | 9 | 插件管理 |
| [Publish](#publish) | 2 | 消息发布 |
| [Relup](#relup) | 7 | 热升级 |
| [Retainer](#retainer) | 6 | 保留消息 |
| [Rules](#rules) | 12 | 规则引擎 |
| [Slow Subscriptions](#slow-subscriptions) | 4 | 慢订阅 |
| [Sources](#sources) | 13 | 规则数据源 |
| [Status](#status) | 1 | 运行状态 |
| [Subscriptions](#subscriptions) | 1 | 订阅 |
| [Telemetry](#telemetry) | 3 | 遥测 |
| [Topics](#topics) | 2 | 主题路由 |
| [Trace](#trace) | 8 | 追踪 |

---

## API Keys

API 密钥（5 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/api_key` | - | - | - | Return api_key list. This API can only be requested using a bearer tok… |
| `POST` | `/api_key` | - | - | JSON | Create new api_key. This API can only be requested using a bearer toke… |
| `DELETE` | `/api_key/{name}` | - | - | - | Delete the specific api_key. This API can only be requested using a be… |
| `GET` | `/api_key/{name}` | - | - | - | Return the specific api_key. This API can only be requested using a be… |
| `PUT` | `/api_key/{name}` | - | - | JSON | Update the specific api_key. This API can only be requested using a be… |

## Actions

规则动作（13 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/action_types` | - | - | - | List available action types |
| `GET` | `/actions` | - | - | - | List bridges |
| `POST` | `/actions` | - | - | JSON | Create bridge |
| `DELETE` | `/actions/{id}` | id | also_delete_dep_actions | - | Delete bridge |
| `GET` | `/actions/{id}` | id | - | - | Get bridge |
| `PUT` | `/actions/{id}` | id | - | JSON | Update bridge |
| `PUT` | `/actions/{id}/enable/{enable}` | id, enable | - | - | Enable or disable bridge |
| `GET` | `/actions/{id}/metrics` | id | - | - | Get action metrics |
| `PUT` | `/actions/{id}/metrics/reset` | id | - | - | Reset action metrics |
| `POST` | `/actions/{id}/{operation}` | id, operation | - | - | Manually start a bridge |
| `POST` | `/actions_probe` | - | - | JSON | Test creating bridge |
| `GET` | `/actions_summary` | - | - | - | Summarize actions |
| `POST` | `/nodes/{node}/actions/{id}/{operation}` | node, id, operation | - | - | Manually start a bridge on a given node |

## Alarms

告警（3 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `DELETE` | `/alarms` | - | - | - | Remove all historical alarms. |
| `GET` | `/alarms` | - | activated | - | List currently activated alarms or historical alarms, determined by qu… |
| `POST` | `/alarms/force_deactivate` | - | - | JSON | Force deactivate an alarm. This operation will forcefully deactivate a… |

## Authentication

认证器（密码/JWT/MySQL/Redis/HTTP 等）（14 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/authentication` | - | - | - | List authenticators for global authentication. |
| `POST` | `/authentication` | - | - | JSON | Create authenticator for global authentication. |
| `PUT` | `/authentication/order` | - | - | JSON | Reorder all authenticators in global authentication chain. |
| `DELETE` | `/authentication/{id}` | id | - | - | Delete authenticator from global authentication chain. |
| `GET` | `/authentication/{id}` | id | - | - | Get authenticator from global authentication chain. |
| `PUT` | `/authentication/{id}` | id | - | JSON | Update authenticator from global authentication chain. |
| `POST` | `/authentication/{id}/import_users` | id | type | JSON | Import users into authenticator in global authentication chain. |
| `PUT` | `/authentication/{id}/position/{position}` | id, position | - | - | Move authenticator in global authentication chain. |
| `GET` | `/authentication/{id}/status` | id | - | - | Get authenticator status from global authentication chain. |
| `GET` | `/authentication/{id}/users` | id | like_user_id, is_superuser | - | List users in authenticator in global authentication chain. |
| `POST` | `/authentication/{id}/users` | id | - | JSON | Create users for authenticator in global authentication chain. |
| `DELETE` | `/authentication/{id}/users/{user_id}` | id, user_id | - | - | Delete user in authenticator in global authentication chain. |
| `GET` | `/authentication/{id}/users/{user_id}` | id, user_id | - | - | Get user from authenticator in global authentication chain. |
| `PUT` | `/authentication/{id}/users/{user_id}` | id, user_id | - | JSON | Update user in authenticator in global authentication chain. |

## Authorization

认证/授权（登录、JWT、MFA、OAuth2、SSO）（25 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `DELETE` | `/authorization/cache` | - | - | - | Clean all authorization cache in the cluster. |
| `GET` | `/authorization/settings` | - | - | - | Get authorization settings |
| `PUT` | `/authorization/settings` | - | - | JSON | Update authorization settings |
| `GET` | `/authorization/sources` | - | - | - | List all authorization sources |
| `POST` | `/authorization/sources` | - | - | JSON | Add a new source |
| `DELETE` | `/authorization/sources/built_in_database/rules` | - | - | - | Delete all rules for all 'users', 'clients' and 'all' |
| `DELETE` | `/authorization/sources/built_in_database/rules/all` | - | - | - | Delete rules for 'all' |
| `GET` | `/authorization/sources/built_in_database/rules/all` | - | - | - | Show the list of rules for 'all' |
| `POST` | `/authorization/sources/built_in_database/rules/all` | - | - | JSON | Create/Update the list of rules for 'all'. |
| `GET` | `/authorization/sources/built_in_database/rules/clients` | - | like_clientid | - | Show the list of rules for clients |
| `POST` | `/authorization/sources/built_in_database/rules/clients` | - | - | JSON | Add new rule for 'clientid' |
| `DELETE` | `/authorization/sources/built_in_database/rules/clients/{clientid}` | - | - | - | Delete rule for 'clientid' |
| `GET` | `/authorization/sources/built_in_database/rules/clients/{clientid}` | - | - | - | Get rule for 'clientid' |
| `PUT` | `/authorization/sources/built_in_database/rules/clients/{clientid}` | - | - | JSON | Set rule for 'clientid' |
| `GET` | `/authorization/sources/built_in_database/rules/users` | - | like_username | - | Show the list of rules for users |
| `POST` | `/authorization/sources/built_in_database/rules/users` | - | - | JSON | Add new rule for 'username' |
| `DELETE` | `/authorization/sources/built_in_database/rules/users/{username}` | - | - | - | Delete rule for 'username' |
| `GET` | `/authorization/sources/built_in_database/rules/users/{username}` | - | - | - | Get rule for 'username' |
| `PUT` | `/authorization/sources/built_in_database/rules/users/{username}` | - | - | JSON | Set rule for 'username' |
| `PUT` | `/authorization/sources/order` | - | - | JSON | Reorder all authorization sources. |
| `DELETE` | `/authorization/sources/{type}` | type | - | - | Delete source |
| `GET` | `/authorization/sources/{type}` | type | - | - | Get a authorization source |
| `PUT` | `/authorization/sources/{type}` | type | - | JSON | Update source |
| `POST` | `/authorization/sources/{type}/move` | type | - | JSON | Change the exection order of sources |
| `GET` | `/authorization/sources/{type}/status` | type | - | - | Get a authorization source |

## Auto Subscribe

自动订阅（2 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/mqtt/auto_subscribe` | - | - | - | Get auto subscribe topic list |
| `PUT` | `/mqtt/auto_subscribe` | - | - | JSON | Update auto subscribe topic list |

## Banned

封禁（4 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `DELETE` | `/banned` | - | - | - | Clear all banned data. |
| `GET` | `/banned` | - | clientid, username, peerhost, like_clientid, like_username …共7 | - | List all currently banned client IDs, usernames and IP addresses.<br/F… |
| `POST` | `/banned` | - | - | JSON | Add a client ID, username or IP address to the blacklist. |
| `DELETE` | `/banned/{as}/{who}` | as, who | - | - | Remove a client ID, username or IP address from the blacklist. |

## Bridges

桥接（旧版）（11 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/bridges` | - | - | - | List bridges |
| `POST` | `/bridges` | - | - | JSON | Create bridge |
| `DELETE` | `/bridges/{id}` | id | - | - | Delete bridge |
| `GET` | `/bridges/{id}` | id | - | - | Get bridge |
| `PUT` | `/bridges/{id}` | id | - | JSON | Update bridge |
| `PUT` | `/bridges/{id}/enable/{enable}` | id, enable | - | - | Enable or disable bridge |
| `GET` | `/bridges/{id}/metrics` | id | - | - | Get bridge metrics |
| `PUT` | `/bridges/{id}/metrics/reset` | id | - | - | Reset bridge metrics |
| `POST` | `/bridges/{id}/{operation}` | id, operation | - | - | Stop or restart bridge |
| `POST` | `/bridges_probe` | - | - | JSON | Test creating bridge |
| `POST` | `/nodes/{node}/bridges/{id}/{operation}` | node, id, operation | - | - | Stop/restart bridge |

## Clients

MQTT 客户端（在线会话）（14 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/clients` | - | node, username, ip_address, conn_state, clean_start …共13 | - | List clients |
| `POST` | `/clients/kickout/bulk` | - | - | JSON | Kick out a batch of client by client IDs |
| `DELETE` | `/clients/{clientid}` | clientid | - | - | Kick out client by client ID |
| `GET` | `/clients/{clientid}` | clientid | - | - | Get clients info by client ID |
| `DELETE` | `/clients/{clientid}/authorization/cache` | clientid | - | - | Clean client authz cache in the cluster. |
| `GET` | `/clients/{clientid}/authorization/cache` | clientid | - | - | Get client authz cache in the cluster. |
| `GET` | `/clients/{clientid}/inflight_messages` | clientid | payload, max_payload_bytes | - | Get client in-flight messages |
| `GET` | `/clients/{clientid}/mqueue_messages` | clientid | payload, max_payload_bytes | - | Get client mqueue messages |
| `POST` | `/clients/{clientid}/subscribe` | clientid | - | JSON | Subscribe |
| `POST` | `/clients/{clientid}/subscribe/bulk` | clientid | - | JSON | Subscribe bulk |
| `GET` | `/clients/{clientid}/subscriptions` | clientid | - | - | Get client subscriptions |
| `POST` | `/clients/{clientid}/unsubscribe` | clientid | - | JSON | Unsubscribe |
| `POST` | `/clients/{clientid}/unsubscribe/bulk` | clientid | - | JSON | Unsubscribe bulk |
| `GET` | `/sessions_count` | - | since | - | Get the total number of sessions in the cluster.<br/By default, it inc… |

## Cluster

集群管理（6 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/cluster` | - | - | - | Get cluster info |
| `GET` | `/cluster/invitation` | - | - | - | Get the execution status of all asynchronous invite status per node |
| `GET` | `/cluster/topology` | - | - | - | Get RLOG cluster topology: connections between core and replicant node… |
| `DELETE` | `/cluster/{node}/force_leave` | - | - | - | Force leave node from cluster |
| `PUT` | `/cluster/{node}/invite` | - | - | JSON | Invite node to cluster |
| `PUT` | `/cluster/{node}/invite_async` | - | - | - | Send a join invitation to a node to join the cluster but do not wait f… |

## CoAP Gateways

CoAP 网关（1 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `POST` | `/gateways/coap/clients/{clientid}/request` | clientid | - | JSON | Send a Request to a Client |

## Configs

配置中心（任意配置项读写）（17 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/configs` | - | key, node | - | Get all the configurations of the specified keys, including hot and no… |
| `PUT` | `/configs` | - | mode, ignore_readonly | JSON | Update the configurations of the specified keys. |
| `GET` | `/configs/alarm` | - | - | - | Get the sub-configurations under alarm |
| `PUT` | `/configs/alarm` | - | - | JSON | Update the sub-configurations under alarm |
| `GET` | `/configs/broker` | - | - | - | Get the sub-configurations under broker |
| `PUT` | `/configs/broker` | - | - | JSON | Update the sub-configurations under broker |
| `GET` | `/configs/dashboard` | - | - | - | Get the sub-configurations under dashboard |
| `PUT` | `/configs/dashboard` | - | - | JSON | Update the sub-configurations under dashboard |
| `GET` | `/configs/global_zone` | - | - | - | Get the MQTT-related configuration |
| `PUT` | `/configs/global_zone` | - | - | JSON | Update MQTT-related configuration |
| `GET` | `/configs/log` | - | - | - | Get the sub-configurations under log |
| `PUT` | `/configs/log` | - | - | JSON | Update the sub-configurations under log |
| `GET` | `/configs/sys_topics` | - | - | - | Get the sub-configurations under sys_topics |
| `PUT` | `/configs/sys_topics` | - | - | JSON | Update the sub-configurations under sys_topics |
| `GET` | `/configs/sysmon` | - | - | - | Get the sub-configurations under sysmon |
| `PUT` | `/configs/sysmon` | - | - | JSON | Update the sub-configurations under sysmon |
| `POST` | `/configs_reset/{rootname}` | rootname | conf_path | - | Reset the config entry specified by the query string parameter conf_pa… |

## Connectors

连接器（9 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/connectors` | - | - | - | List connectors |
| `POST` | `/connectors` | - | - | JSON | Create connector |
| `DELETE` | `/connectors/{id}` | id | - | - | Delete connector |
| `GET` | `/connectors/{id}` | id | - | - | Get connector |
| `PUT` | `/connectors/{id}` | id | - | JSON | Update connector |
| `PUT` | `/connectors/{id}/enable/{enable}` | id, enable | - | - | Enable or disable connector |
| `POST` | `/connectors/{id}/{operation}` | id, operation | - | - | Manually start a connector |
| `POST` | `/connectors_probe` | - | - | JSON | Test creating connector |
| `POST` | `/nodes/{node}/connectors/{id}/{operation}` | node, id, operation | - | - | Manually start a connector on a given node |

## Dashboard

Dashboard 用户/SSO（8 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `POST` | `/login` | - | - | JSON | Dashboard authentication |
| `POST` | `/logout` | - | - | JSON | Dashboard user logout.<br/This endpoint is only for the Dashboard, not… |
| `GET` | `/schemas/{name}` | name | - | - | Get the schema JSON of the specified name. NOTE: only intended for EMQ… |
| `GET` | `/users` | - | - | - | Dashboard list users |
| `POST` | `/users` | - | - | JSON | Create dashboard user |
| `DELETE` | `/users/{username}` | username | - | - | Delete dashboard user |
| `PUT` | `/users/{username}` | username | - | JSON | Update dashboard user description |
| `POST` | `/users/{username}/change_pwd` | username | - | JSON | Change dashboard user password |

## Data Backup

数据备份（6 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `POST` | `/data/export` | - | - | JSON | Export a data backup file |
| `GET` | `/data/files` | - | - | - | List backup files |
| `POST` | `/data/files` | - | - | JSON | Upload a data backup file |
| `DELETE` | `/data/files/{filename}` | filename | node | - | Delete a data backup file |
| `GET` | `/data/files/{filename}` | filename | node | - | Download a data backup file |
| `POST` | `/data/import` | - | - | JSON | Import a data backup file |

## Error Codes

错误码（2 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/error_codes` | - | - | - | API Error Codes |
| `GET` | `/error_codes/{code}` | code | - | - | API Error Codes |

## ExHook

ExHook 扩展钩子（7 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/exhooks` | - | - | - | List all servers |
| `POST` | `/exhooks` | - | - | JSON | Add a server |
| `DELETE` | `/exhooks/{name}` | name | - | - | Delete the server |
| `GET` | `/exhooks/{name}` | name | - | - | Get the detail information of Exhook server |
| `PUT` | `/exhooks/{name}` | name | - | JSON | Update the server |
| `GET` | `/exhooks/{name}/hooks` | name | - | - | Get the hooks information of server |
| `POST` | `/exhooks/{name}/move` | name | - | JSON | Move the server.<br/NOTE: The position should be "front \| rear \| befor… |

## Gateway Authentication

网关认证（11 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `DELETE` | `/gateways/{name}/authentication` | name | - | - | Delete gateway authenticator |
| `GET` | `/gateways/{name}/authentication` | name | - | - | Get authenticator configuration |
| `POST` | `/gateways/{name}/authentication` | name | - | JSON | Create authenticator for gateway |
| `PUT` | `/gateways/{name}/authentication` | name | - | JSON | Update authenticator configuration |
| `POST` | `/gateways/{name}/authentication/import_users` | name | - | JSON | Import users |
| `GET` | `/gateways/{name}/authentication/users` | name | page, limit, like_user_id, is_superuser | - | List users for gateway authenticator |
| `POST` | `/gateways/{name}/authentication/users` | name | - | JSON | Add user for gateway authenticator |
| `DELETE` | `/gateways/{name}/authentication/users/{uid}` | name, uid | - | - | Delete user for gateway authenticator |
| `GET` | `/gateways/{name}/authentication/users/{uid}` | name, uid | - | - | Get user info for gateway authenticator |
| `PUT` | `/gateways/{name}/authentication/users/{uid}` | name, uid | - | JSON | Update user info for gateway authenticator |
| `POST` | `/gateways/{name}/listeners/{id}/authentication/import_users` | name, id | - | JSON | Import users |

## Gateway Clients

网关客户端（6 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/gateways/{name}/clients` | name | node, clientid, username, ip_address, conn_state …共19 | - | List gateway's clients |
| `DELETE` | `/gateways/{name}/clients/{clientid}` | clientid, name | - | - | Kick out client |
| `GET` | `/gateways/{name}/clients/{clientid}` | clientid, name | - | - | Get client info |
| `GET` | `/gateways/{name}/clients/{clientid}/subscriptions` | clientid, name | - | - | List client's subscription |
| `POST` | `/gateways/{name}/clients/{clientid}/subscriptions` | clientid, name | - | JSON | Add subscription for client |
| `DELETE` | `/gateways/{name}/clients/{clientid}/subscriptions/{topic}` | topic, clientid, name | - | - | Delete client's subscription |

## Gateway Listeners

网关监听器（14 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/gateways/{name}/listeners` | name | - | - | List all listeners |
| `POST` | `/gateways/{name}/listeners` | name | - | JSON | Add listener |
| `DELETE` | `/gateways/{name}/listeners/{id}` | name, id | - | - | Delete listener |
| `GET` | `/gateways/{name}/listeners/{id}` | name, id | - | - | Get listener config |
| `PUT` | `/gateways/{name}/listeners/{id}` | name, id | - | JSON | Update listener config |
| `DELETE` | `/gateways/{name}/listeners/{id}/authentication` | name, id | - | - | Delete the listener's authenticator |
| `GET` | `/gateways/{name}/listeners/{id}/authentication` | name, id | - | - | Get the listener's authenticator |
| `POST` | `/gateways/{name}/listeners/{id}/authentication` | name, id | - | JSON | Create authenticator for listener |
| `PUT` | `/gateways/{name}/listeners/{id}/authentication` | name, id | - | JSON | Update config of authenticator for listener |
| `GET` | `/gateways/{name}/listeners/{id}/authentication/users` | name, id | page, limit | - | List authenticator's users |
| `POST` | `/gateways/{name}/listeners/{id}/authentication/users` | name, id | - | JSON | Add user for an authenticator |
| `DELETE` | `/gateways/{name}/listeners/{id}/authentication/users/{uid}` | name, id, uid | - | - | Delete user |
| `GET` | `/gateways/{name}/listeners/{id}/authentication/users/{uid}` | name, id, uid | - | - | Get user info |
| `PUT` | `/gateways/{name}/listeners/{id}/authentication/users/{uid}` | name, id, uid | - | JSON | Update user info |

## Gateways

网关总览（4 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/gateways` | - | status | - | List all gateways |
| `GET` | `/gateways/{name}` | name | - | - | Get gateway |
| `PUT` | `/gateways/{name}` | name | - | JSON | Load or update the gateway confs |
| `PUT` | `/gateways/{name}/enable/{enable}` | name, enable | - | - | Enable or disable gateway |

## Listeners

MQTT 监听器（10 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/listeners` | - | type | - | List all running node's listeners for the specified type. |
| `POST` | `/listeners` | - | - | JSON | Create the specified listener on all nodes. |
| `DELETE` | `/listeners/{id}` | - | - | - | Delete the specified listener on all nodes. |
| `GET` | `/listeners/{id}` | - | - | - | List all running node's listeners for the specified id. |
| `POST` | `/listeners/{id}` | - | - | JSON | **(已废弃)** Create the specified listener on all nodes. |
| `PUT` | `/listeners/{id}` | - | - | JSON | Update the specified listener on all nodes. |
| `POST` | `/listeners/{id}/restart` | - | - | - | Restart listeners on all nodes. |
| `POST` | `/listeners/{id}/start` | - | - | - | Start the listener on all nodes. |
| `POST` | `/listeners/{id}/stop` | - | - | - | Stop the listener on all nodes. |
| `GET` | `/listeners_status` | - | - | - | List all running node's listeners live status. group by listener type |

## LwM2M Gateways

LwM2M 网关（4 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/gateways/lwm2m/clients/{clientid}/lookup` | clientid | path, action | - | List Client's Resources |
| `POST` | `/gateways/lwm2m/clients/{clientid}/observe` | clientid | path, enable | - | Observe a Resource |
| `POST` | `/gateways/lwm2m/clients/{clientid}/read` | clientid | path | - | Read Value from a Resource Path |
| `POST` | `/gateways/lwm2m/clients/{clientid}/write` | clientid | path, type, value | - | Write a Value to Resource Path |

## MQTT

MQTT 订阅/主题（13 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/mqtt/delayed` | - | - | - | Get delayed status |
| `PUT` | `/mqtt/delayed` | - | - | JSON | Enable or disable delayed, set max delayed messages |
| `GET` | `/mqtt/delayed/messages` | - | - | - | List delayed messages |
| `DELETE` | `/mqtt/delayed/messages/{node}/{msgid}` | node, msgid | - | - | Delete delayed message |
| `GET` | `/mqtt/delayed/messages/{node}/{msgid}` | node, msgid | - | - | View delayed message |
| `DELETE` | `/mqtt/delayed/messages/{topic}` | topic | - | - | Delete delayed message |
| `GET` | `/mqtt/topic_metrics` | - | - | - | List topic metrics |
| `POST` | `/mqtt/topic_metrics` | - | - | JSON | Create topic metrics |
| `PUT` | `/mqtt/topic_metrics` | - | - | JSON | Reset telemetry status |
| `DELETE` | `/mqtt/topic_metrics/{topic}` | topic | - | - | Delete topic metrics |
| `GET` | `/mqtt/topic_metrics/{topic}` | topic | - | - | Get topic metrics |
| `GET` | `/mqtt/topic_rewrite` | - | - | - | List all rewrite rules |
| `PUT` | `/mqtt/topic_rewrite` | - | - | JSON | Update all rewrite rules |

## Metrics

指标（7 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/metrics` | - | aggregate, node | - | EMQX metrics |
| `DELETE` | `/monitor` | - | - | - | Clear monitor (statistics) data for the whole cluster. |
| `GET` | `/monitor` | - | latest | - | List monitor (statistics) data for the whole cluster. |
| `GET` | `/monitor/nodes/{node}` | node | latest | - | List the monitor (statistics) data on the specified node. |
| `GET` | `/monitor_current` | - | - | - | Current monitor (statistics) data, e.g. number of connections and conn… |
| `GET` | `/monitor_current/nodes/{node}` | node | - | - | Node monitor (statistics) data, e.g. number of connections and connect… |
| `GET` | `/stats` | - | - | - | EMQX stats |

## Monitor

监控（5 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/prometheus` | - | - | - | Get Prometheus config info |
| `PUT` | `/prometheus` | - | - | JSON | Update Prometheus config |
| `GET` | `/prometheus/auth` | - | - | - | Get Prometheus Metrics for AuthN, AuthZ and Banned |
| `GET` | `/prometheus/data_integration` | - | - | - | Get Prometheus Metrics for Data Integration |
| `GET` | `/prometheus/stats` | - | - | - | Get Prometheus Metrics |

## Nodes

集群节点（4 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/nodes` | - | - | - | List EMQX nodes |
| `GET` | `/nodes/{node}` | - | - | - | Get node info |
| `GET` | `/nodes/{node}/metrics` | - | - | - | Get node run-time counter metrics. Such as received or sent bytes or m… |
| `GET` | `/nodes/{node}/stats` | - | - | - | Get node run-time stats. Such as the number of topics, connections, et… |

## Plugins

插件管理（9 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/plugins` | - | - | - | List all installed plugins |
| `POST` | `/plugins/install` | - | - | JSON | Install a new plugin |
| `DELETE` | `/plugins/{name}` | - | - | - | Delete a plugin |
| `GET` | `/plugins/{name}` | - | - | - | Get a plugin description |
| `GET` | `/plugins/{name}/config` | - | - | - | Get plugin config |
| `PUT` | `/plugins/{name}/config` | - | - | JSON | Update plugin config |
| `POST` | `/plugins/{name}/move` | - | - | JSON | Move plugin within plugin hierarchy |
| `GET` | `/plugins/{name}/schema` | - | - | - | Get installed plugin's AVRO schema |
| `PUT` | `/plugins/{name}/{action}` | action | - | - | Trigger action on an installed plugin |

## Publish

消息发布（2 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `POST` | `/publish` | - | - | JSON | Publish a message |
| `POST` | `/publish/bulk` | - | - | JSON | Publish a batch of messages |

## Relup

热升级（7 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `DELETE` | `/relup/package` | - | - | - | Delete the installed hot upgrade package |
| `GET` | `/relup/package` | - | - | - | Get the installed hot upgrade package |
| `POST` | `/relup/package/upload` | - | - | JSON | Upload a hot upgrade package |
| `GET` | `/relup/status` | - | - | - | Get the hot upgrade status of all nodes |
| `GET` | `/relup/status/{node}` | - | - | - | Get the hot upgrade status of a specified node |
| `POST` | `/relup/upgrade` | - | - | - | Upgrade all nodes |
| `POST` | `/relup/upgrade/{node}` | - | - | - | Upgrade a specified node |

## Retainer

保留消息（6 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/mqtt/retainer` | - | - | - | View config |
| `PUT` | `/mqtt/retainer` | - | - | JSON | Update retainer config. |
| `DELETE` | `/mqtt/retainer/message/{topic}` | topic | - | - | Delete matching messages. |
| `GET` | `/mqtt/retainer/message/{topic}` | topic | - | - | Lookup a message by a topic without wildcards. |
| `DELETE` | `/mqtt/retainer/messages` | - | - | - | Delete all retained messages |
| `GET` | `/mqtt/retainer/messages` | - | topic, page, limit | - | List retained messages. |

## Rules

规则引擎（12 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/rule_engine` | - | - | - | Get rule engine configuration. |
| `PUT` | `/rule_engine` | - | - | JSON | Update rule engine configuration. |
| `GET` | `/rule_events` | - | - | - | List rule events |
| `POST` | `/rule_test` | - | - | JSON | Test a rule |
| `GET` | `/rules` | - | enable, from, like_id, like_from, like_description …共8 | - | List rules |
| `POST` | `/rules` | - | - | JSON | Create a rule |
| `DELETE` | `/rules/{id}` | id | - | - | Delete rule |
| `GET` | `/rules/{id}` | id | - | - | Get rule |
| `PUT` | `/rules/{id}` | id | - | JSON | Update rule |
| `GET` | `/rules/{id}/metrics` | id | - | - | Get rule metrics |
| `PUT` | `/rules/{id}/metrics/reset` | id | - | - | Reset rule metrics |
| `POST` | `/rules/{id}/test` | id | - | JSON | Apply a rule for testing |

## Slow Subscriptions

慢订阅（4 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `DELETE` | `/slow_subscriptions` | - | - | - | Clear current data and re count slow topic |
| `GET` | `/slow_subscriptions` | - | - | - | View slow topics statistics record data |
| `GET` | `/slow_subscriptions/settings` | - | - | - | View slow subs settings |
| `PUT` | `/slow_subscriptions/settings` | - | - | JSON | Update slow subs settings |

## Sources

规则数据源（13 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `POST` | `/nodes/{node}/sources/{id}/{operation}` | node, id, operation | - | - | Manually start a bridge on a given node |
| `GET` | `/source_types` | - | - | - | List available source types |
| `GET` | `/sources` | - | - | - | List sources |
| `POST` | `/sources` | - | - | JSON | Create source |
| `DELETE` | `/sources/{id}` | id | also_delete_dep_actions | - | Delete source |
| `GET` | `/sources/{id}` | id | - | - | Get source |
| `PUT` | `/sources/{id}` | id | - | JSON | Update source |
| `PUT` | `/sources/{id}/enable/{enable}` | id, enable | - | - | Enable or disable bridge |
| `GET` | `/sources/{id}/metrics` | id | - | - | Get source metrics |
| `PUT` | `/sources/{id}/metrics/reset` | id | - | - | Reset source metrics |
| `POST` | `/sources/{id}/{operation}` | id, operation | - | - | Manually start a bridge |
| `POST` | `/sources_probe` | - | - | JSON | Test creating bridge |
| `GET` | `/sources_summary` | - | - | - | Summarize sources |

## Status

运行状态（1 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/status` | - | format | - | Serves as a health check for the node.<br/Returns response to describe… |

## Subscriptions

订阅（1 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/subscriptions` | - | node, clientid, qos, topic, match_topic …共7 | - | List subscriptions |

## Telemetry

遥测（3 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/telemetry/data` | - | - | - | Get telemetry data |
| `GET` | `/telemetry/status` | - | - | - | Get telemetry status |
| `PUT` | `/telemetry/status` | - | - | JSON | Enable or disable telemetry |

## Topics

主题路由（2 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/topics` | - | topic, node | - | Topics list |
| `GET` | `/topics/{topic}` | topic | - | - | Lookup topic info by name |

## Trace

追踪（8 个接口）

| 方法 | 路径 | 路径参数 | 查询参数 | Body | 说明 |
| --- | --- | --- | --- | --- | --- |
| `DELETE` | `/trace` | - | - | - | Clear all traces |
| `GET` | `/trace` | - | - | - | List all trace |
| `POST` | `/trace` | - | - | JSON | Create new trace |
| `DELETE` | `/trace/{name}` | - | - | - | Delete specified trace |
| `GET` | `/trace/{name}/download` | - | - | - | Download trace log by name |
| `GET` | `/trace/{name}/log` | - | - | - | view trace log |
| `GET` | `/trace/{name}/log_detail` | - | - | - | get trace log file's metadata, such as size, last update time |
| `PUT` | `/trace/{name}/stop` | - | - | - | Stop trace by name |

---

## 调用方式

本包未逐一封装上述接口，任选一种调用：

```php
use Cnhuzige\Emqx\EmqxClient;

$emqx = new EmqxClient(['base_url' => 'http://127.0.0.1:18083', 'api_key' => 'k', 'secret_key' => 's']);

// 1. 通用调用：method + path + query + body
$emqx->request('GET', 'api/v5/listeners', ['limit' => 100]);

// 2. 已封装分组
$emqx->clients()->ids();
$emqx->publish()->message('a/b', ['cmd' => 'reboot']);

// 3. 接口自省
$emqx->endpoints();                    // 全部 293 条
$emqx->endpoints('Configs');           // 指定分组
\Cnhuzige\Emqx\Api\Definitions::search('listener');
```
*（内容由AI生成，仅供参考）*
