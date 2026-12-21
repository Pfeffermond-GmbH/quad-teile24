---
name: agents
description: 'Lists and identifies saved AI agents (DE: KI-Agenten), their readable shop data and reserved Pickware identity; explains activation, manual starts and inbox-answer follow-up.'
metadata:
    relevant-tools: set_agent_activation trigger_agent
---

# Operating saved AI agents

A custom agent runs a standing task in the background, started on demand, on its schedule or on subscribed shop events. Use this guidance to read or operate saved agents. Activate `agent-definitions` for drafting or changing their task, templates, working method, schedule, events or permissions. This interactive chat is not itself a background agent.

## Reading configured agents and agent data

Read `pickware_ai_agent` records like any other shop data; switching an agent on or off and starting a run do not read them. Identify an agent by its `id`, not its label. Look up the ID before acting on a named agent; if labels coincide, ask which agent the merchant means instead of choosing one.

- To list all configured agents, list `pickware_ai_agent` completely, not one page, and request the fields needed, such as `label`, `active`, `timezone`, `scheduleCron`, `eventTypes`, and `taskTemplateId`. The default fields are `id` and `label`; request other settings explicitly. Check the returned `status`: `incomplete` does not establish a complete list.
{{ emailTrigger }} - This shop supports starting an agent by email. The agent stores it as `emailTriggerEnabled`; request that field too when reading an agent's triggers. Pickware AI assigns the agent's address and shows it in the agent's details in the administration; the shop does not store it.
- Messages sent by agents are `pickware_ai_inbox_message` records, with `pickware_ai_inbox_message_action`, `pickware_ai_inbox_message_step`, and `pickware_ai_inbox_message_context_element` children. Their `agent` association links to `pickware_ai_agent`. The shop exposes no agent run-history entity. The entity schemas list further readable fields and associations.
- A stored task is not a complete view of a template agent's runtime settings. Use `agent-definitions` for how its saved working method is changed; do not reconstruct those settings from the task.

## The Pickware agent

The agent with the `id` `5f5f70636b77725f70775f6167656e74`, labelled "Pickware", is the reserved shop identity for Pickware's inbox messages, not proof that automatic agent reviews are enabled. It is not one of the merchant's agents, so leave it out when you list or count them. Listing `pickware_ai_agent` still returns it, because it is the author of its inbox messages, but switching agents on or off and starting runs refuse its `id`, and no definition is ever saved under it: it cannot be changed, switched on or off, or started from the shop, and its `active` value does not say whether it is currently at work. Never name it as an inbox message action's `targetAgentId`.

When one of its inbox messages proposes a change to the working method of an agent, only a person decides that change: with the message's actions for the change as posted, or with the buttons of the change card that a chat about the message shows for a refined version. You never decide it yourself.

## Switching an agent on or off

Switch an agent off or on by its `id` with the dedicated activation action. In a chat it can still be loaded when it is not at hand yet; an unattended run can neither switch agents on or off nor start runs. Never draft a changed definition merely for activation, because saving it replaces the agent's configuration. Definition edits preserve the existing activation state; a new agent starts switched on.

## Starting a run on demand

Start a run on demand by the agent's `id` with the dedicated start action, which a chat can likewise still load. The agent must already exist in the shop and be switched on. A successful start returns `status: "started"`; it does not contain the run's result.

No schedule or subscription is needed for manual starts or agent-targeted inbox answers. The runtime receives the chosen action even when the merchant chose a negative answer such as "Decline". Runtime acceptance closes the message and records the answer, not successful execution; runtime refusal leaves the message open and the answer unrecorded. An action without an agent target uses a shop handler instead.

The run happens in the background. Any report it produces reaches the Pickware AI inbox according to its reporting instructions.
